<?php

namespace App\Models;

use App\Support\Lookups;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kota extends Model
{
    protected $table = 'kotas';
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // the cached city/group/vihara/pandita lists must never be stale
        static::saved(fn () => Lookups::forgetHierarchy());
        static::deleted(fn () => Lookups::forgetHierarchy());
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class)->orderBy('nama_group');
    }

    /** Adds `members_count` (all members living under this city). */
    public function scopeWithMemberCount($q)
    {
        return $q->addSelect(['members_count' => Dataumat::query()
            ->selectRaw('count(*)')
            ->join('viharas', 'viharas.id', '=', 'dataumats.vihara_id')
            ->join('groups', 'groups.id', '=', 'viharas.group_id')
            ->whereColumn('groups.kota_id', 'kotas.id')]);
    }
}
