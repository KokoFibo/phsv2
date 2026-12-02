<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuideController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $isDeveloper = $request->user()->role === Role::Developer;

        // Developer-level information is only shown to Developers.
        $visible = array_values(array_filter(Role::cases(), fn (Role $r) => $isDeveloper || $r !== Role::Developer));
        $ids = array_map(fn (Role $r) => $r->value, $visible);

        return Inertia::render('Guide/Index', [
            'isDeveloper' => $isDeveloper,
            'roles' => array_map(fn (Role $r) => ['value' => $r->value, 'label' => $r->label()], $visible),
            // who may create/assign which role — derived from the same rule the Users screen enforces
            'creates' => array_map(fn (Role $r) => [
                'role' => $r->value,
                'creates' => array_values(array_intersect(array_map(fn (Role $c) => $c->value, $r->creatable()), $ids)),
            ], array_values(array_filter($visible, fn (Role $r) => $r !== Role::Inactive))),
        ]);
    }
}
