<?php

namespace App\Services\Import;

use App\Models\Dataumat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Imports a mysqldump of the previous PHS database (phs12) into this schema, keeping primary keys. */
class LegacyImporter
{
    /** @var array<string,array{imported:int,skipped:int}> */
    private array $stats = [];

    /** @var list<string> */
    private array $warnings = [];

    /** @var array<int,int> legacy user id → new user id */
    private array $userMap = [];

    /** @var array<string,array<int,true>> known ids per table after import */
    private array $ids = ['kotas' => [], 'groups' => [], 'viharas' => [], 'panditas' => []];

    /**
     * @param  'merge'|'replace'  $mode
     * @return array{tables:list<array{table:string,imported:int,skipped:int}>,warnings:list<string>}
     */
    public function run(string $path, string $mode = 'merge', bool $withUsers = false): array
    {
        $parser = new SqlDumpParser($path);
        $present = $parser->tables();

        if (! in_array('dataumats', $present, true) && ! in_array('kotas', $present, true)) {
            throw new \RuntimeException(__('This file does not look like a PHS database dump (no kotas / dataumats tables found).'));
        }

        // Group the rows per table first so we can honour foreign-key order.
        $buffer = ['panditas' => [], 'kotas' => [], 'groups' => [], 'viharas' => [], 'users' => [], 'dataumats' => []];
        foreach ($parser->rows(array_keys($buffer)) as [$table, $row]) {
            $buffer[$table][] = $row;
        }

        DB::transaction(function () use ($buffer, $mode, $withUsers) {
            if ($mode === 'replace') {
                $this->wipe();
            }
            $this->loadExistingIds();

            $this->simple('panditas', $buffer['panditas'], fn ($r) => ['nama_pandita' => $this->str($r['nama_pandita'] ?? null)]);
            $this->simple('kotas', $buffer['kotas'], fn ($r) => ['nama_kota' => $this->str($r['nama_kota'] ?? null)]);
            $this->simple('groups', $buffer['groups'], fn ($r) => ['kota_id' => (int) ($r['kota_id'] ?? 0), 'nama_group' => $this->str($r['nama_group'] ?? null)], 'kotas', 'kota_id');
            $this->simple('viharas', $buffer['viharas'], fn ($r) => ['group_id' => (int) ($r['group_id'] ?? 0), 'nama_vihara' => $this->str($r['nama_vihara'] ?? null)], 'groups', 'group_id');

            if ($withUsers) {
                $this->users($buffer['users']);
            }
            $this->members($buffer['dataumats']);
        });

        return [
            'tables' => collect($this->stats)->map(fn ($s, $t) => ['table' => $t] + $s)->values()->all(),
            'warnings' => array_slice($this->warnings, 0, 15),
        ];
    }

    private function wipe(): void
    {
        // accounts survive a replace, but must not point at records that are about to disappear
        DB::table('users')->update(['vihara_id' => null, 'pandita_id' => null]);

        Schema::disableForeignKeyConstraints();
        try {
            foreach (['dataumats', 'viharas', 'groups', 'kotas', 'panditas'] as $t) {
                DB::table($t)->delete();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function loadExistingIds(): void
    {
        foreach (array_keys($this->ids) as $t) {
            $this->ids[$t] = DB::table($t)->pluck('id')->mapWithKeys(fn ($id) => [(int) $id => true])->all();
        }
    }

    /** Upsert rows that only have a name + optional parent. */
    private function simple(string $table, array $rows, callable $map, ?string $parentTable = null, ?string $parentKey = null): void
    {
        $this->stats[$table] = ['imported' => 0, 'skipped' => 0];

        foreach ($rows as $r) {
            $id = (int) ($r['id'] ?? 0);
            $data = $map($r);

            $nameCol = array_key_last($data);
            if ($id <= 0 || ($data[$nameCol] ?? '') === '') {
                $this->stats[$table]['skipped']++;
                continue;
            }
            if ($parentTable && ! isset($this->ids[$parentTable][$data[$parentKey]])) {
                $this->stats[$table]['skipped']++;
                $this->warn("{$table} #{$id}: parent {$parentKey}={$data[$parentKey]} not found");
                continue;
            }

            try {
                DB::transaction(function () use ($table, $id, $data, $r) {
                    DB::table($table)->updateOrInsert(['id' => $id], $data + [
                        'created_at' => $this->date($r['created_at'] ?? null, true) ?? now(),
                        'updated_at' => $this->date($r['updated_at'] ?? null, true) ?? now(),
                    ]);
                });
                $this->ids[$table][$id] = true;
                $this->stats[$table]['imported']++;
            } catch (Throwable $e) {
                $this->stats[$table]['skipped']++;
                $this->warn("{$table} #{$id}: ".$this->shortError($e));
            }
        }
    }

    private function users(array $rows): void
    {
        $this->stats['users'] = ['imported' => 0, 'skipped' => 0];

        foreach ($rows as $r) {
            $email = mb_strtolower($this->str($r['email'] ?? null));
            $legacyId = (int) ($r['id'] ?? 0);

            if ($email === '' || empty($r['password'])) {
                $this->stats['users']['skipped']++;
                continue;
            }
            if ($existing = DB::table('users')->where('email', $email)->first()) {
                $this->userMap[$legacyId] = (int) $existing->id; // never overwrite existing accounts
                $this->stats['users']['skipped']++;
                continue;
            }

            $row = [
                'name' => $this->str($r['name'] ?? $email),
                'email' => $email,
                'password' => $r['password'], // already a bcrypt hash
                'role' => min(3, max(0, (int) ($r['role'] ?? 0))),
                'vihara_id' => isset($this->ids['viharas'][(int) ($r['vihara_id'] ?? 0)]) ? (int) $r['vihara_id'] : null,
                'pandita_id' => isset($this->ids['panditas'][(int) ($r['pandita_id'] ?? 0)]) ? (int) $r['pandita_id'] : null,
                'locale' => 'id',
                'theme' => 'light',
                'created_at' => $this->date($r['created_at'] ?? null, true) ?? now(),
                'updated_at' => $this->date($r['updated_at'] ?? null, true) ?? now(),
            ];
            // keep the legacy id when it is free, so created_by links stay meaningful
            if ($legacyId > 0 && ! DB::table('users')->where('id', $legacyId)->exists()) {
                $row['id'] = $legacyId;
            }

            $newId = DB::table('users')->insertGetId($row);
            $this->userMap[$legacyId] = (int) $newId;
            $this->stats['users']['imported']++;
        }
    }

    private function members(array $rows): void
    {
        $this->stats['dataumats'] = ['imported' => 0, 'skipped' => 0];
        $dropped = 0;

        foreach ($rows as $r) {
            $id = (int) ($r['id'] ?? 0);
            $vihara = (int) ($r['vihara_id'] ?? 0);
            $name = $this->str($r['nama_umat'] ?? null);

            if ($id <= 0 || $name === '' || ! isset($this->ids['viharas'][$vihara])) {
                $this->stats['dataumats']['skipped']++;
                $this->warn("dataumats #{$id}: ".($name === '' ? 'empty name' : "vihara {$vihara} not found"));
                continue;
            }
            $pandita = (int) ($r['pandita_id'] ?? 0);
            $asal = (int) ($r['vihara_asal'] ?? 0);
            if ($pandita && ! isset($this->ids['panditas'][$pandita])) {
                $dropped++;
            }

            $data = [
                'vihara_id' => $vihara,
                'pandita_id' => isset($this->ids['panditas'][$pandita]) ? $pandita : null,
                'vihara_asal' => isset($this->ids['viharas'][$asal]) ? $asal : $vihara,
                'nama_umat' => $name,
                'nama_alias' => $this->nullable($r['nama_alias'] ?? null),
                'mandarin' => $this->nullable($r['mandarin'] ?? null),
                'gender' => $this->gender($r['gender'] ?? null),
                'tgl_lahir' => $this->date($r['tgl_lahir'] ?? null),
                'alamat' => $this->nullable($r['alamat'] ?? null),
                'telp' => $this->nullable($r['telp'] ?? null),
                'hp' => $this->nullable($r['hp'] ?? null),
                'email' => $this->nullable($r['email'] ?? null),
                'pengajak' => $this->nullable($r['pengajak'] ?? null),
                'penjamin' => $this->nullable($r['penjamin'] ?? null),
                'tgl_mohonTao' => $this->date($r['tgl_mohonTao'] ?? null),
                'tgl_sd3h' => $this->date($r['tgl_sd3h'] ?? null),
                'tgl_vtotal' => $this->date($r['tgl_vtotal'] ?? null),
                'status' => $this->status($r['status'] ?? null),
                'keterangan' => $this->nullable($r['keterangan'] ?? null),
                'created_by' => $this->userMap[(int) ($r['created_by'] ?? 0)] ?? null,
                'created_at' => $this->date($r['created_at'] ?? null, true) ?? now(),
                'updated_at' => $this->date($r['updated_at'] ?? null, true) ?? now(),
                'deleted_at' => null,
            ];

            try {
                DB::transaction(fn () => DB::table('dataumats')->updateOrInsert(['id' => $id], $data));
                $this->stats['dataumats']['imported']++;
            } catch (Throwable $e) {
                $this->stats['dataumats']['skipped']++;
                $this->warn("dataumats #{$id}: ".$this->shortError($e));
            }
        }

        if ($dropped) {
            $this->warn("{$dropped} members referenced a pandita that does not exist; the pandita was left empty.");
        }
    }

    // ------------------------------------------------------------- value helpers

    private function str(mixed $v): string
    {
        return trim((string) ($v ?? ''));
    }

    private function nullable(mixed $v): ?string
    {
        $s = $this->str($v);

        return $s === '' ? null : $s;
    }

    private function date(mixed $v, bool $withTime = false): ?string
    {
        $s = $this->str($v);
        if ($s === '' || str_starts_with($s, '0000')) {
            return null;
        }
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return $withTime ? substr($s, 0, 19) : substr($s, 0, 10);
    }

    private function gender(mixed $v): ?string
    {
        return match (mb_strtolower($this->str($v))) {
            'laki-laki', 'laki', 'l', 'male', 'm', 'pria' => 'male',
            'perempuan', 'p', 'female', 'f', 'wanita' => 'female',
            default => null,
        };
    }

    private function status(mixed $v): string
    {
        return match (mb_strtolower($this->str($v))) {
            'inactive', 'non-active', 'nonactive', 'tidak aktif' => 'inactive',
            'moved', 'pindah' => 'moved',
            'deceased', 'meninggal', 'almarhum' => 'deceased',
            default => 'active',
        };
    }

    private function warn(string $m): void
    {
        $this->warnings[] = $m;
    }

    private function shortError(Throwable $e): string
    {
        return mb_substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 140);
    }
}
