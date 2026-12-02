<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberRequest;
use App\Models\Dataumat;
use App\Services\Hierarchy;
use App\Support\MemberFilters;
use App\Support\Paginated;
use App\Support\Toast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        $f = MemberFilters::fromRequest($request);

        $members = Dataumat::query()
            ->with(['vihara.group.kota', 'pandita'])
            ->filter($f)
            ->orderBy($f['sort'], $f['dir'])
            ->orderByDesc('id')
            ->paginate($f['per_page'])
            ->withQueryString();

        $years = Dataumat::query()->whereNotNull('tgl_mohonTao')
            ->pluck('tgl_mohonTao')->map(fn ($d) => (int) $d->year)->unique()->sortDesc()->values()->all();

        return Inertia::render('Members/Index', [
            'members' => Paginated::from($members, fn (Dataumat $m) => $m->toRow()),
            'filters' => $f,
            'tree' => Hierarchy::tree(),
            'panditas' => Hierarchy::panditas(),
            'years' => $years,
            'statuses' => Dataumat::STATUSES,
            'canEdit' => true,
            'serverPdf' => \App\Services\MemberExporter::serverPdfAvailable(),
            'view' => $request->integer('view') ?: null,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Members/Form', [
            'member' => null,
            // ?vihara=&pandita= keep the last choice when using "Save & add another"
            'defaults' => [
                'vihara_id' => $request->integer('vihara') ?: $user->vihara_id,
                'pandita_id' => $request->integer('pandita') ?: $user->pandita_id,
            ],
            'tree' => Hierarchy::tree(),
            'panditas' => Hierarchy::panditas(),
            'statuses' => Dataumat::STATUSES,
        ]);
    }

    public function store(MemberRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('add_another');
        $data['vihara_asal'] ??= $data['vihara_id'];
        $data['created_by'] = $request->user()->id;

        $member = Dataumat::create($data);
        $toast = Toast::ok(__(':name has been added.', ['name' => $member->nama_umat]));

        if ($request->boolean('add_another')) {
            return redirect()->route('members.create', ['vihara' => $member->vihara_id, 'pandita' => $member->pandita_id])->with('toast', $toast);
        }

        return redirect()->route('members.index')->with('toast', $toast);
    }

    public function show(Dataumat $member): JsonResponse
    {
        $member->load(['vihara.group.kota', 'pandita', 'viharaAsal', 'creator', 'editor']);
        $g = $member->vihara?->group;

        return response()->json([
            ...$member->toRow(),
            'nama_umat' => $member->nama_umat,
            'alamat' => $member->alamat,
            'latitude' => $member->latitude,
            'longitude' => $member->longitude,
            'telp' => $member->telp,
            'hp' => $member->hp,
            'email' => $member->email,
            'pengajak' => $member->pengajak,
            'penjamin' => $member->penjamin,
            'tgl_sd3h' => $member->tgl_sd3h?->toDateString(),
            'tgl_vtotal' => $member->tgl_vtotal?->toDateString(),
            'keterangan' => $member->keterangan,
            'lunar_tao' => $member->lunar_tao,
            'vihara_asal' => $member->viharaAsal?->nama_vihara,
            'kota' => $g?->kota?->nama_kota,
            'created_by' => $member->creator?->name,
            'updated_by' => $member->editor?->name,
            'created_at' => $member->created_at?->toDateString(),
            'updated_at' => $member->updated_at?->toDateString(),
        ]);
    }

    public function edit(Dataumat $member): Response
    {
        return Inertia::render('Members/Form', [
            'member' => [
                'id' => $member->id,
                'vihara_id' => $member->vihara_id,
                'vihara_asal' => $member->vihara_asal,
                'pandita_id' => $member->pandita_id,
                'nama_umat' => $member->nama_umat,
                'nama_alias' => $member->nama_alias,
                'mandarin' => $member->mandarin,
                'gender' => $member->gender,
                'tgl_lahir' => $member->tgl_lahir?->toDateString(),
                'alamat' => $member->alamat,
                'latitude' => $member->latitude,
                'longitude' => $member->longitude,
                'telp' => $member->telp,
                'hp' => $member->hp,
                'email' => $member->email,
                'pengajak' => $member->pengajak,
                'penjamin' => $member->penjamin,
                'tgl_mohonTao' => $member->tgl_mohonTao?->toDateString(),
                'tgl_sd3h' => $member->tgl_sd3h?->toDateString(),
                'tgl_vtotal' => $member->tgl_vtotal?->toDateString(),
                'status' => $member->status,
                'keterangan' => $member->keterangan,
            ],
            'defaults' => ['vihara_id' => null, 'pandita_id' => null],
            'tree' => Hierarchy::tree(),
            'panditas' => Hierarchy::panditas(),
            'statuses' => Dataumat::STATUSES,
        ]);
    }

    public function update(MemberRequest $request, Dataumat $member): RedirectResponse
    {
        $data = $request->safe()->except('add_another');
        $data['updated_by'] = $request->user()->id;
        $member->update($data);

        return redirect()->route('members.index')->with('toast', Toast::ok(__(':name has been updated.', ['name' => $member->nama_umat])));
    }

    public function destroy(Request $request, Dataumat $member): RedirectResponse
    {
        $member->forceFill(['deleted_by' => $request->user()->id])->saveQuietly();
        $member->delete(); // soft delete → shows up in the Arsip Terhapus (archive of deleted members)

        return back()->with('toast', Toast::ok(__(':name has been moved to the archive.', ['name' => $member->nama_umat])));
    }

    /** Warn (don't block) when a member with the same name and birth date already exists. */
    public function checkDuplicate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_umat' => ['required', 'string', 'max:255'],
            'tgl_lahir' => ['required', 'date'],
            'ignore_id' => ['nullable', 'integer'],
        ]);

        $dupes = Dataumat::query()->with('vihara')
            ->whereRaw('lower(nama_umat) = ?', [mb_strtolower(trim($data['nama_umat']))])
            ->whereDate('tgl_lahir', $data['tgl_lahir'])
            ->when($data['ignore_id'] ?? null, fn ($q, $id) => $q->where('id', '!=', $id))
            ->limit(5)->get()
            ->map(fn ($m) => ['id' => $m->id, 'nama_umat' => $m->nama_umat, 'vihara' => $m->vihara?->nama_vihara, 'tgl_lahir' => $m->tgl_lahir?->toDateString()]);

        return response()->json(['duplicates' => $dupes]);
    }
}
