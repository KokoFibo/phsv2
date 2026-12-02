<?php

namespace App\Services\Import;

use App\Models\Dataumat;
use App\Models\Group;
use App\Models\Kota;
use App\Models\Pandita;
use App\Models\Vihara;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;

/**
 * Imports members from .xlsx/.xls/.csv. The same code path serves the preview (dry run) and the real import.
 */
class SpreadsheetImporter
{
    /** header aliases → canonical column */
    private const ALIASES = [
        'name' => 'nama_umat', 'nama' => 'nama_umat', 'full name' => 'nama_umat', 'fullname' => 'nama_umat', '姓名' => 'nama_umat',
        'alias' => 'nama_alias', 'chinese name' => 'mandarin', 'mandarin' => 'mandarin', '中文姓名' => 'mandarin',
        'sex' => 'gender', 'jenis kelamin' => 'gender', '性別' => 'gender',
        'birth date' => 'tgl_lahir', 'dob' => 'tgl_lahir', 'tanggal lahir' => 'tgl_lahir', '出生日期' => 'tgl_lahir',
        'address' => 'alamat', 'mobile' => 'hp', 'phone' => 'telp', 'telepon' => 'telp', 'email address' => 'email',
        'introducer' => 'pengajak', 'guarantor' => 'penjamin',
        'tgl_mohontao' => 'tgl_mohon_tao', 'tgl_mohon tao' => 'tgl_mohon_tao', 'tao date' => 'tgl_mohon_tao', '求道日期' => 'tgl_mohon_tao',
        'tgl_vtotal' => 'tgl_vegetarian_total', 'vegetarian' => 'tgl_vegetarian_total',
        'notes' => 'keterangan', 'city' => 'kota', 'vihara_name' => 'vihara', 'temple' => 'vihara', 'priest' => 'pandita',
    ];

    private array $kotas = [];       // norm name → id
    private array $groups = [];      // kotaId|norm → id
    private array $viharas = [];     // groupId|norm → id
    private array $viharaByName = []; // norm → [ids]
    private array $viharaGroup = []; // id → group id
    private array $panditas = [];    // norm name → id
    private int $temp = 0;           // negative ids for "would be created" entities in a dry run
    private array $existingKeys = [];

    public function __construct(private bool $createMissing = true, private bool $skipDuplicates = true)
    {
    }

    /**
     * @return array{total:int,valid:int,invalid:int,duplicates:int,created:int,errors:list<array{row:int,message:string}>}
     */
    public function run(string $path, bool $commit, int $userId): array
    {
        $rows = $this->read($path);
        $this->loadLookups();

        $result = ['total' => 0, 'valid' => 0, 'invalid' => 0, 'duplicates' => 0, 'created' => 0, 'errors' => []];
        $batch = [];
        $seen = [];

        $flush = function () use (&$batch, &$result) {
            if ($batch) {
                foreach (array_chunk($batch, 200) as $chunk) {
                    Dataumat::insert($chunk);
                }
                $result['created'] += count($batch);
                $batch = [];
            }
        };

        $run = function () use ($rows, $commit, $userId, &$result, &$batch, &$seen, $flush) {
            foreach ($rows as $i => $row) {
                $line = $i + 2; // header is line 1
                if ($this->isEmpty($row)) {
                    continue;
                }
                $result['total']++;
                $errors = [];
                $data = $this->map($row, $errors, $commit);

                if ($errors) {
                    $result['invalid']++;
                    if (count($result['errors']) < 100) {
                        $result['errors'][] = ['row' => $line, 'message' => implode('; ', $errors)];
                    }
                    continue;
                }

                $key = mb_strtolower($data['nama_umat']).'|'.($data['tgl_lahir'] ?? '');
                if ($data['tgl_lahir'] && $this->skipDuplicates && (isset($this->existingKeys[$key]) || isset($seen[$key]))) {
                    $result['duplicates']++;
                    continue;
                }
                $seen[$key] = true;
                $result['valid']++;

                if ($commit) {
                    $now = now();
                    $batch[] = $data + ['created_by' => $userId, 'created_at' => $now, 'updated_at' => $now];
                    if (count($batch) >= 200) {
                        $flush();
                    }
                }
            }
            $flush();
        };

        $commit ? DB::transaction($run) : $run();

        return $result;
    }

    // ----------------------------------------------------------------- reading

    /** @return list<array<string,mixed>> rows keyed by canonical header */
    private function read(string $path): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();
        $raw = $sheet->toArray(null, true, false, false); // keep raw values (dates as serial numbers)
        $head = array_shift($raw) ?? [];

        $keys = [];
        foreach ($head as $i => $h) {
            $n = mb_strtolower(trim((string) $h));
            $keys[$i] = self::ALIASES[$n] ?? str_replace([' ', '-'], '_', $n);
        }

        $rows = [];
        foreach ($raw as $r) {
            $assoc = [];
            foreach ($keys as $i => $k) {
                if ($k !== '') {
                    $assoc[$k] = $r[$i] ?? null;
                }
            }
            $rows[] = $assoc;
        }

        return $rows;
    }

    private function isEmpty(array $row): bool
    {
        foreach ($row as $v) {
            if (trim((string) $v) !== '') {
                return false;
            }
        }

        return true;
    }

    // ----------------------------------------------------------------- mapping

    private function map(array $row, array &$errors, bool $commit): array
    {
        $s = fn (string $k) => ($v = trim((string) ($row[$k] ?? ''))) === '' ? null : $v;

        $name = $s('nama_umat');
        $name || $errors[] = __('Full name is required');

        $gender = null;
        if ($g = $s('gender')) {
            $gender = match (mb_strtolower($g)) {
                'male', 'm', 'l', 'laki-laki', 'laki', 'pria', '男', '乾', '童' => 'male',
                'female', 'f', 'p', 'perempuan', 'wanita', '女', '坤' => 'female',
                default => null,
            };
            $gender ?? $errors[] = __('Unknown gender ":v"', ['v' => $g]);
        }

        $dates = [];
        foreach (['tgl_lahir', 'tgl_mohon_tao', 'tgl_sd3h', 'tgl_vegetarian_total'] as $col) {
            $dates[$col] = $this->date($row[$col] ?? null, $col, $errors);
        }

        $email = $s('email');
        if ($email && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = __('Invalid email ":v"', ['v' => $email]);
            $email = null;
        }

        $status = mb_strtolower((string) $s('status'));
        $status = in_array($status, Dataumat::STATUSES, true) ? $status : ($status === '' ? 'active' : null);
        $status ?? $errors[] = __('Unknown status');

        $viharaId = $this->resolveVihara($s('kota'), $s('group'), $s('vihara'), $commit, $errors);
        $panditaId = $this->resolvePandita($s('pandita'), $commit, $errors);

        return [
            'vihara_id' => $viharaId,
            'pandita_id' => $panditaId,
            'vihara_asal' => $viharaId,
            'nama_umat' => $name,
            'nama_alias' => $s('nama_alias'),
            'mandarin' => $s('mandarin'),
            'gender' => $gender,
            'tgl_lahir' => $dates['tgl_lahir'],
            'alamat' => $s('alamat'),
            'telp' => $s('telp'),
            'hp' => $s('hp'),
            'email' => $email,
            'pengajak' => $s('pengajak'),
            'penjamin' => $s('penjamin'),
            'tgl_mohonTao' => $dates['tgl_mohon_tao'],
            'tgl_sd3h' => $dates['tgl_sd3h'],
            'tgl_vtotal' => $dates['tgl_vegetarian_total'],
            'status' => $status ?? 'active',
            'keterangan' => $s('keterangan'),
        ];
    }

    private function date(mixed $v, string $col, array &$errors): ?string
    {
        if ($v === null || trim((string) $v) === '') {
            return null;
        }
        try {
            if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) { // Excel serial date
                return Carbon::instance(XlDate::excelToDateTimeObject((float) $v))->toDateString();
            }
            $str = trim((string) $v);
            if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$#', $str, $m)) { // d/m/Y
                return Carbon::createFromDate((int) $m[3], (int) $m[2], (int) $m[1])->toDateString();
            }

            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            $errors[] = __('Invalid date in :col', ['col' => $col]);

            return null;
        }
    }

    // ------------------------------------------------------- master-data lookup

    private function norm(?string $v): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $v)));
    }

    private function loadLookups(): void
    {
        foreach (Kota::all() as $k) {
            $this->kotas[$this->norm($k->nama_kota)] = $k->id;
        }
        foreach (Group::all() as $g) {
            $this->groups[$g->kota_id.'|'.$this->norm($g->nama_group)] = $g->id;
        }
        foreach (Vihara::all() as $v) {
            $this->viharas[$v->group_id.'|'.$this->norm($v->nama_vihara)] = $v->id;
            $this->viharaByName[$this->norm($v->nama_vihara)][] = $v->id;
            $this->viharaGroup[$v->id] = $v->group_id;
        }
        foreach (Pandita::all() as $p) {
            $this->panditas[$this->norm($p->nama_pandita)] = $p->id;
        }

        if ($this->skipDuplicates) {
            Dataumat::query()->whereNotNull('tgl_lahir')->select('nama_umat', 'tgl_lahir')->each(function ($m) {
                $this->existingKeys[mb_strtolower($m->nama_umat).'|'.$m->tgl_lahir->toDateString()] = true;
            }, 1000);
        }
    }

    private function resolvePandita(?string $name, bool $commit, array &$errors): ?int
    {
        if (! $name) {
            $errors[] = __('Pandita is required');

            return null;
        }
        $n = $this->norm($name);
        if (isset($this->panditas[$n])) {
            return $this->panditas[$n];
        }
        if (! $this->createMissing) {
            $errors[] = __('Pandita ":v" not found', ['v' => $name]);

            return null;
        }

        return $this->panditas[$n] = $commit ? Pandita::create(['nama_pandita' => $name])->id : --$this->temp;
    }

    private function resolveVihara(?string $kota, ?string $group, ?string $vihara, bool $commit, array &$errors): ?int
    {
        if (! $vihara) {
            $errors[] = __('Vihara is required');

            return null;
        }
        $nv = $this->norm($vihara);

        // Exact path given: kota + group + vihara
        if ($kota && $group) {
            $nk = $this->norm($kota);
            $ng = $this->norm($group);

            $kid = $this->kotas[$nk] ?? null;
            if (! $kid) {
                if (! $this->createMissing) {
                    $errors[] = __('City ":v" not found', ['v' => $kota]);

                    return null;
                }
                $kid = $this->kotas[$nk] = $commit ? Kota::create(['nama_kota' => $kota])->id : --$this->temp;
            }
            $gid = $this->groups[$kid.'|'.$ng] ?? null;
            if (! $gid) {
                if (! $this->createMissing) {
                    $errors[] = __('Group ":v" not found', ['v' => $group]);

                    return null;
                }
                $gid = $this->groups[$kid.'|'.$ng] = $commit ? Group::create(['kota_id' => $kid, 'nama_group' => $group])->id : --$this->temp;
            }
            if ($id = $this->viharas[$gid.'|'.$nv] ?? null) {
                return $id;
            }
            if (! $this->createMissing) {
                $errors[] = __('Vihara ":v" not found', ['v' => $vihara]);

                return null;
            }
            $id = $commit ? Vihara::create(['group_id' => $gid, 'nama_vihara' => $vihara])->id : --$this->temp;
            $this->viharas[$gid.'|'.$nv] = $id;
            $this->viharaByName[$nv][] = $id;

            return $id;
        }

        // Only the vihara name: it must identify exactly one existing vihara
        $matches = $this->viharaByName[$nv] ?? [];
        if (count($matches) === 1) {
            return $matches[0];
        }
        $errors[] = count($matches) > 1
            ? __('Vihara ":v" exists in several groups — add kota and group', ['v' => $vihara])
            : __('Vihara ":v" not found — add kota and group so it can be created', ['v' => $vihara]);

        return null;
    }
}
