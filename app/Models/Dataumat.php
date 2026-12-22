<?php

namespace App\Models;

use App\Services\Lunar;
use App\Support\Lookups;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dataumat extends Model
{
    use SoftDeletes;

    public const STATUSES = ['active', 'inactive', 'moved', 'deceased'];
    public const SORTABLE = ['id', 'nama_umat', 'tgl_mohonTao', 'tgl_lahir', 'created_at'];

    protected $table = 'dataumats';
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => Lookups::forgetYears());
        static::deleted(fn () => Lookups::forgetYears());
        static::restored(fn () => Lookups::forgetYears());
    }

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date:Y-m-d',
            'tgl_mohonTao' => 'date:Y-m-d',
            'tgl_sd3h' => 'date:Y-m-d',
            'tgl_vtotal' => 'date:Y-m-d',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function vihara(): BelongsTo
    {
        return $this->belongsTo(Vihara::class);
    }

    public function viharaAsal(): BelongsTo
    {
        return $this->belongsTo(Vihara::class, 'vihara_asal');
    }

    public function pandita(): BelongsTo
    {
        return $this->belongsTo(Pandita::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ---------- derived values ----------

    public function getUmurAttribute(): ?int
    {
        return $this->tgl_lahir?->age;
    }

    /** 童/女 up to age 16, 乾/坤 above (traditional "chien-khun" title). */
    public function getChienkhunAttribute(): ?string
    {
        $young = $this->umur !== null && $this->umur <= 16;

        return match ($this->gender) {
            'male' => $young ? '童' : '乾',
            'female' => $young ? '女' : '坤',
            default => null,
        };
    }

    public function getLunarTaoAttribute(): string
    {
        return Lunar::format($this->tgl_mohonTao);
    }

    // ---------- filtering ----------

    /**
     * @param  array<string,mixed>  $f  keys: search, kota, group, vihara, pandita, year, gender, status,
     *                                   vegetarian (1|2), sd3h (1|2), age_min, age_max
     */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        $q->when($f['search'] ?? null, function (Builder $q, string $s) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $s).'%';
            $q->where(fn (Builder $w) => $w->where('nama_umat', 'like', $like)
                ->orWhere('nama_alias', 'like', $like)
                ->orWhere('mandarin', 'like', $like)
                ->orWhere('hp', 'like', $like));
        });

        if (! empty($f['vihara'])) {
            $q->where('vihara_id', (int) $f['vihara']);
        } elseif (! empty($f['group'])) {
            $q->whereIn('vihara_id', Vihara::query()->select('id')->where('group_id', (int) $f['group']));
        } elseif (! empty($f['kota'])) {
            $q->whereIn('vihara_id', Vihara::query()->select('id')
                ->whereIn('group_id', Group::query()->select('id')->where('kota_id', (int) $f['kota'])));
        }

        $q->when($f['pandita'] ?? null, fn (Builder $q, $v) => $q->where('pandita_id', (int) $v));
        $q->when($f['gender'] ?? null, fn (Builder $q, $v) => $q->where('gender', $v));
        $q->when($f['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v));
        $q->when($f['year'] ?? null, fn (Builder $q, $v) => $q->whereBetween('tgl_mohonTao', [sprintf('%04d-01-01', $v), sprintf('%04d-12-31', $v)]));

        foreach (['vegetarian' => 'tgl_vtotal', 'sd3h' => 'tgl_sd3h'] as $key => $col) {
            $v = (string) ($f[$key] ?? '');
            if ($v === '1') {
                $q->whereNotNull($col);
            } elseif ($v === '2') {
                $q->whereNull($col);
            }
        }

        // age → birth-date window
        if (isset($f['age_min']) && $f['age_min'] !== null && $f['age_min'] !== '') {
            $q->whereDate('tgl_lahir', '<=', Carbon::today()->subYears((int) $f['age_min']));
        }
        if (isset($f['age_max']) && $f['age_max'] !== null && $f['age_max'] !== '') {
            $q->whereDate('tgl_lahir', '>', Carbon::today()->subYears((int) $f['age_max'] + 1));
        }

        return $q;
    }

    // ---------- presentation ----------

    /** Compact shape used by the member list and exports. */
    public function toRow(): array
    {
        $v = $this->vihara;
        $g = $v?->group;

        return [
            'id' => $this->id,
            'nama_umat' => $this->nama_umat,
            'nama_alias' => $this->nama_alias,
            'hp' => $this->hp,
            'mandarin' => $this->mandarin,
            'gender' => $this->gender,
            'chienkhun' => $this->chienkhun,
            'umur' => $this->umur,
            'tgl_lahir' => $this->tgl_lahir?->toDateString(),
            'tgl_mohonTao' => $this->tgl_mohonTao?->toDateString(),
            'status' => $this->status,
            'kota' => $g?->kota?->nama_kota,
            'group' => $g?->nama_group,
            'vihara' => $v?->nama_vihara,
            'pandita' => $this->pandita?->nama_pandita,
            'vegetarian' => $this->tgl_vtotal !== null,
            'sd3h' => $this->tgl_sd3h !== null,
        ];
    }
}
