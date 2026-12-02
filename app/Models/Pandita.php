<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pandita extends Model
{
    protected $table = 'panditas';
    protected $guarded = ['id'];

    public function scopeWithMemberCount($q)
    {
        return $q->addSelect(['members_count' => Dataumat::query()
            ->selectRaw('count(*)')
            ->whereColumn('dataumats.pandita_id', 'panditas.id')]);
    }
}
