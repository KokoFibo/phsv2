<?php

namespace App\Models;

use App\Support\Lookups;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vihara extends Model
{
    protected $table = 'viharas';
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // the cached city/group/vihara/pandita lists must never be stale
        static::saved(fn () => Lookups::forgetHierarchy());
        static::deleted(fn () => Lookups::forgetHierarchy());
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function scopeWithMemberCount($q)
    {
        return $q->addSelect(['members_count' => Dataumat::query()
            ->selectRaw('count(*)')
            ->whereColumn('dataumats.vihara_id', 'viharas.id')]);
    }
}
