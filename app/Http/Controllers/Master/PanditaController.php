<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Dataumat;
use App\Models\Pandita;
use App\Models\User;
use App\Support\Paginated;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PanditaController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $items = Pandita::query()->withMemberCount()
            ->when($search !== '', fn ($q) => $q->where('nama_pandita', 'like', "%{$search}%"))
            ->orderBy('nama_pandita')
            ->paginate(Paginated::perPage($request->integer('per_page') ?: null, [5, 10, 25, 50]))
            ->withQueryString();

        return Inertia::render('Master/Panditas', [
            'items' => Paginated::from($items, fn ($p) => ['id' => $p->id, 'name' => $p->nama_pandita, 'members_count' => (int) $p->members_count]),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('panditas', 'nama_pandita')]]);
        Pandita::create(['nama_pandita' => trim($data['name'])]);

        return back()->with('toast', Toast::ok(__('Pandita added.')));
    }

    public function update(Request $request, Pandita $pandita): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255', Rule::unique('panditas', 'nama_pandita')->ignore($pandita->id)]]);
        $pandita->update(['nama_pandita' => trim($data['name'])]);

        return back()->with('toast', Toast::ok(__('Pandita updated.')));
    }

    public function destroy(Pandita $pandita): RedirectResponse
    {
        if (Dataumat::withTrashed()->where('pandita_id', $pandita->id)->exists()) {
            return back()->with('toast', Toast::error(__('This pandita still has members. Move them first.')));
        }
        User::where('pandita_id', $pandita->id)->update(['pandita_id' => null]);
        $pandita->delete();

        return back()->with('toast', Toast::ok(__('Pandita deleted.')));
    }
}
