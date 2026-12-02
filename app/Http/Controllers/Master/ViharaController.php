<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Dataumat;
use App\Models\Group;
use App\Models\Kota;
use App\Models\User;
use App\Models\Vihara;
use App\Support\Paginated;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ViharaController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $kota = $request->integer('kota') ?: null;
        $group = $request->integer('group') ?: null;

        $items = Vihara::query()->with('group.kota')->withMemberCount()
            ->when($group, fn ($q) => $q->where('group_id', $group))
            ->when(! $group && $kota, fn ($q) => $q->whereIn('group_id', Group::select('id')->where('kota_id', $kota)))
            ->when($search !== '', fn ($q) => $q->where('nama_vihara', 'like', "%{$search}%"))
            ->orderBy('nama_vihara')
            ->paginate(Paginated::perPage($request->integer('per_page') ?: null, [5, 10, 25, 50]))
            ->withQueryString();

        return Inertia::render('Master/Viharas', [
            'items' => Paginated::from($items, fn ($v) => [
                'id' => $v->id, 'name' => $v->nama_vihara, 'group_id' => $v->group_id, 'group' => $v->group?->nama_group,
                'kota_id' => $v->group?->kota_id, 'kota' => $v->group?->kota?->nama_kota, 'members_count' => (int) $v->members_count,
            ]),
            'filters' => ['search' => $search, 'kota' => $kota, 'group' => $group],
            'kotas' => Kota::orderBy('nama_kota')->get()->map(fn ($k) => ['id' => $k->id, 'name' => $k->nama_kota])->all(),
            'groups' => Group::orderBy('nama_group')->get()->map(fn ($g) => ['id' => $g->id, 'name' => $g->nama_group, 'kota_id' => $g->kota_id])->all(),
        ]);
    }

    private function rules(Request $request, ?Vihara $vihara = null): array
    {
        return [
            'group_id' => ['required', 'integer', 'exists:groups,id'],
            'name' => ['required', 'string', 'max:255',
                Rule::unique('viharas', 'nama_vihara')->where('group_id', $request->input('group_id'))->ignore($vihara?->id)],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules($request));
        Vihara::create(['group_id' => $data['group_id'], 'nama_vihara' => trim($data['name'])]);

        return back()->with('toast', Toast::ok(__('Vihara added.')));
    }

    public function update(Request $request, Vihara $vihara): RedirectResponse
    {
        $data = $request->validate($this->rules($request, $vihara));
        $vihara->update(['group_id' => $data['group_id'], 'nama_vihara' => trim($data['name'])]);

        return back()->with('toast', Toast::ok(__('Vihara updated.')));
    }

    public function destroy(Vihara $vihara): RedirectResponse
    {
        if (Dataumat::withTrashed()->where('vihara_id', $vihara->id)->exists()) {
            return back()->with('toast', Toast::error(__('This vihara still has members. Move them first.')));
        }
        User::where('vihara_id', $vihara->id)->update(['vihara_id' => null]);
        $vihara->delete();

        return back()->with('toast', Toast::ok(__('Vihara deleted.')));
    }
}
