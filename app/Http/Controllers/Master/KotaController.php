<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Kota;
use App\Support\Paginated;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KotaController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $items = Kota::query()->withCount('groups')->withMemberCount()
            ->when($search !== '', fn ($q) => $q->where('nama_kota', 'like', "%{$search}%"))
            ->orderBy('nama_kota')
            ->paginate(Paginated::perPage($request->integer('per_page') ?: null, [5, 10, 25, 50]))
            ->withQueryString();

        return Inertia::render('Master/Kotas', [
            'items' => Paginated::from($items, fn ($k) => [
                'id' => $k->id, 'name' => $k->nama_kota, 'groups_count' => $k->groups_count, 'members_count' => (int) $k->members_count,
            ]),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('kotas', 'nama_kota')]]);
        Kota::create(['nama_kota' => trim($data['name'])]);

        return back()->with('toast', Toast::ok(__('City added.')));
    }

    public function update(Request $request, Kota $kota): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('kotas', 'nama_kota')->ignore($kota->id)]]);
        $kota->update(['nama_kota' => trim($data['name'])]);

        return back()->with('toast', Toast::ok(__('City updated.')));
    }

    public function destroy(Kota $kota): RedirectResponse
    {
        if ($kota->groups()->exists()) {
            return back()->with('toast', Toast::error(__('This city still has groups. Move or delete them first.')));
        }
        $kota->delete();

        return back()->with('toast', Toast::ok(__('City deleted.')));
    }
}
