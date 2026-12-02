<?php

namespace App\Services;

use App\Models\Kota;
use App\Models\Pandita;

/** Data for the cascading Kota → Group → Vihara pickers. */
class Hierarchy
{
    /** @return list<array{id:int,name:string,groups:list<array>}> */
    public static function tree(): array
    {
        return Kota::query()
            ->with('groups.viharas')
            ->orderBy('nama_kota')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id,
                'name' => $k->nama_kota,
                'groups' => $k->groups->map(fn ($g) => [
                    'id' => $g->id,
                    'name' => $g->nama_group,
                    'viharas' => $g->viharas->map(fn ($v) => ['id' => $v->id, 'name' => $v->nama_vihara])->values()->all(),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /** @return list<array{id:int,name:string}> */
    public static function panditas(): array
    {
        return Pandita::query()->orderBy('nama_pandita')->get()
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->nama_pandita])->values()->all();
    }
}
