<?php

namespace App\Models;

use App\Support\Lookups;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    protected $table = 'groups';
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // the cached city/group/vihara/pandita lists must never be stale
        static::saved(fn () => Lookups::forgetHierarchy());
        static::deleted(fn () => Lookups::forgetHierarchy());
    }

    public function kota(): BelongsTo
    {
        return $this->belongsTo(Kota::class);
    }

    public function viharas(): HasMany
    {
        return $this->hasMany(Vihara::class)->orderBy('nama_vihara');
    }

    public function scopeWithMemberCount($q)
    {
        return $q->addSelect(['members_count' => Dataumat::query()
            ->selectRaw('count(*)')
            ->join('viharas', 'viharas.id', '=', 'dataumats.vihara_id')
            ->whereColumn('viharas.group_id', 'groups.id')]);
    }
}
