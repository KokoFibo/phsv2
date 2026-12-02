<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Dataumat;
use App\Support\Paginated;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Arsip Terhapus": deleted members (soft deleted) can be reviewed and restored here. */
class MemberArchiveController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $items = Dataumat::onlyTrashed()
            ->with(['vihara.group.kota', 'pandita', 'deleter'])
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $q->where(fn ($w) => $w->where('nama_umat', 'like', $like)->orWhere('nama_alias', 'like', $like)->orWhere('mandarin', 'like', $like));
            })
            ->orderByDesc('deleted_at')
            ->paginate(Paginated::perPage($request->integer('per_page') ?: null, [5, 10, 25, 50]))
            ->withQueryString();

        return Inertia::render('Members/Archive', [
            'items' => Paginated::from($items, fn (Dataumat $m) => [
                'id' => $m->id,
                'nama_umat' => $m->nama_umat,
                'mandarin' => $m->mandarin,
                'chienkhun' => $m->chienkhun,
                'vihara' => $m->vihara?->nama_vihara,
                'kota' => $m->vihara?->group?->kota?->nama_kota,
                'pandita' => $m->pandita?->nama_pandita,
                'deleted_at' => $m->deleted_at?->toDateString(),
                'deleted_by' => $m->deleter?->name,
            ]),
            'filters' => ['search' => $search],
            'canPurge' => $request->user()->role === Role::Developer,
        ]);
    }

    public function restore(int $id): RedirectResponse
    {
        $member = Dataumat::onlyTrashed()->findOrFail($id);
        $member->restore();
        $member->forceFill(['deleted_by' => null])->saveQuietly();

        return back()->with('toast', Toast::ok(__(':name has been restored.', ['name' => $member->nama_umat])));
    }

    /** Permanent removal: Developer only. */
    public function purge(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->role === Role::Developer, 404);

        $member = Dataumat::onlyTrashed()->findOrFail($id);
        $member->forceDelete();

        return back()->with('toast', Toast::ok(__(':name has been permanently deleted.', ['name' => $member->nama_umat])));
    }
}
