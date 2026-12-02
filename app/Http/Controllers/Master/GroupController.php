<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\Kota;
use App\Support\Paginated;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $kota = $request->integer('kota') ?: null;

        $items = Group::query()->with('kota')->withCount('viharas')->withMemberCount()
            ->when($kota, fn ($q) => $q->where('kota_id', $kota))
            ->when($search !== '', fn ($q) => $q->where('nama_group', 'like', "%{$search}%"))
            ->orderBy('nama_group')
            ->paginate(Paginated::perPage($request->integer('per_page') ?: null, [5, 10, 25, 50]))
            ->withQueryString();

        return Inertia::render('Master/Groups', [
            'items' => Paginated::from($items, fn ($g) => [
                'id' => $g->id, 'name' => $g->nama_group, 'kota_id' => $g->kota_id, 'kota' => $g->kota?->nama_kota,
                'viharas_count' => $g->viharas_count, 'members_count' => (int) $g->members_count,
            ]),
            'filters' => ['search' => $search, 'kota' => $kota],
            'kotas' => Kota::orderBy('nama_kota')->get()->map(fn ($k) => ['id' => $k->id, 'name' => $k->nama_kota])->all(),
        ]);
    }

    private function rules(Request $request, ?Group $group = null): array
    {
        return [
            'kota_id' => ['required', 'integer', 'exists:kotas,id'],
            'name' => ['required', 'string', 'max:255',
                Rule::unique('groups', 'nama_group')->where('kota_id', $request->input('kota_id'))->ignore($group?->id)],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules($request));
        Group::create(['kota_id' => $data['kota_id'], 'nama_group' => trim($data['name'])]);

        return back()->with('toast', Toast::ok(__('Group added.')));
    }

    public function update(Request $request, Group $group): RedirectResponse
    {
        $data = $request->validate($this->rules($request, $group));
        $group->update(['kota_id' => $data['kota_id'], 'nama_group' => trim($data['name'])]);

        return back()->with('toast', Toast::ok(__('Group updated.')));
    }

    public function destroy(Group $group): RedirectResponse
    {
        if ($group->viharas()->exists()) {
            return back()->with('toast', Toast::error(__('This group still has viharas. Move or delete them first.')));
        }
        $group->delete();

        return back()->with('toast', Toast::ok(__('Group deleted.')));
    }
}
