<?php

namespace App\Models;

use App\Support\Lookups;
use Illuminate\Database\Eloquent\Model;

class Pandita extends Model
{
    protected $table = 'panditas';
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // the cached city/group/vihara/pandita lists must never be stale
        static::saved(fn () => Lookups::forgetHierarchy());
        static::deleted(fn () => Lookups::forgetHierarchy());
    }

    public function scopeWithMemberCount($q)
    {
        return $q->addSelect(['members_count' => Dataumat::query()
            ->selectRaw('count(*)')
            ->whereColumn('dataumats.pandita_id', 'panditas.id')]);
    }
}
