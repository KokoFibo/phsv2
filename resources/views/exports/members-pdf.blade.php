<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai">
<style>
    @page { size: A4 landscape; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body { margin: 0; font-family: 'Noto Sans CJK TC','Noto Sans TC','Microsoft JhengHei','PingFang TC','Segoe UI',Helvetica,Arial,sans-serif; font-size: 9.5px; color: #1d2230; }
    header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #e0850b; padding-bottom: 8px; margin-bottom: 10px; }
    .brand { display: flex; align-items: center; gap: 10px; }
    .brand img { width: 34px; height: 34px; border-radius: 50%; }
    h1 { font-size: 15px; margin: 0; letter-spacing: -0.01em; }
    .sub { color: #6b7080; font-size: 9px; margin-top: 2px; }
    .meta { text-align: right; color: #6b7080; font-size: 9px; line-height: 1.5; }
    .filters { margin: 0 0 8px 0; }
    .chip { display: inline-block; background: #fff8eb; color: #843c0f; border: 1px solid #fdecc8; border-radius: 99px; padding: 1px 8px; margin: 0 4px 3px 0; font-size: 8.5px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1d2230; color: #fff; text-align: left; font-weight: 600; font-size: 8.5px; padding: 5px 6px; }
    td { padding: 4px 6px; border-bottom: 1px solid #e7e4dd; vertical-align: top; }
    tr { page-break-inside: avoid; }
    tbody tr:nth-child(even) td { background: #faf9f7; }
    tr.inactive td { color: #8a8d99; }
    .n { color: #8a8d99; width: 22px; }
    .zh { color: #6b7080; }
    .small { color: #6b7080; font-size: 8.5px; }
    .tag { font-weight: 600; }
    .note { margin-top: 8px; color: #6b7080; font-size: 8.5px; }
    .bar { position: sticky; top: 0; display: flex; align-items: center; gap: 12px; padding: 10px 14px; margin: -10px -10px 12px; background: #1d2230; color: #fff; font-size: 12px; }
    .bar button { background: #c26606; color: #fff; border: 0; border-radius: 8px; padding: 8px 14px; font-size: 12px; font-weight: 600; cursor: pointer; }
    .bar span { color: #b9bdca; }
    @media print { .bar { display: none; } }
</style>
</head>
<body>
@isset($print)
    <div class="bar">
        <button type="button" onclick="window.print()">{{ __('Print / Save as PDF') }}</button>
        <span>{{ __('Tip: choose "Save as PDF" as the printer.') }}</span>
    </div>
    <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 500); });</script>
@endisset
<header>
    <div class="brand">
        <img src="{{ $logo }}" alt="">
        <div><h1>{{ __('Member list') }}</h1><div class="sub">Pelita Hati Suci</div></div>
    </div>
    <div class="meta">{{ now()->translatedFormat('d M Y H:i') }}<br>{{ __(':n members', ['n' => $total]) }}@if (! empty($exportedBy))<br><strong>{{ __('Exported by :name', ['name' => $exportedBy]) }}</strong>@endif</div>
</header>

@if (count($summary))
    <div class="filters">@foreach ($summary as $s)<span class="chip">{{ $s }}</span>@endforeach</div>
@endif

<table>
    <thead>
    <tr>
        <th>#</th>
        <th>{{ __('Full name') }}</th>
        <th>{{ __('Gender') }} / {{ __('Age') }}</th>
        <th>{{ __('Date of birth') }}</th>
        <th>{{ __('Vihara') }}</th>
        <th>{{ __('Pandita') }}</th>
        <th>{{ __('Mobile') }}</th>
        <th>{{ __('Date of Tao request') }}</th>
        <th>{{ __('Full vegetarian') }}</th>
        <th>{{ __('Status') }}</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($members as $i => $m)
        <tr class="{{ $m->status !== 'active' ? 'inactive' : '' }}">
            <td class="n">{{ $i + 1 }}</td>
            <td><strong>{{ $m->nama_umat }}</strong>@if ($m->nama_alias) <span class="small">({{ $m->nama_alias }})</span>@endif<br><span class="zh">{{ $m->mandarin }}</span></td>
            <td><span class="tag">{{ $m->chienkhun }}</span> {{ $m->umur !== null ? $m->umur : '' }}</td>
            <td>{{ $m->tgl_lahir?->format('d/m/Y') }}</td>
            <td>{{ $m->vihara?->nama_vihara }}<br><span class="small">{{ $m->vihara?->group?->kota?->nama_kota }} · {{ $m->vihara?->group?->nama_group }}</span></td>
            <td>{{ $m->pandita?->nama_pandita }}</td>
            <td>{{ $m->hp ?: $m->telp }}</td>
            <td>{{ $m->tgl_mohonTao?->format('d/m/Y') }}@if ($m->tgl_mohonTao)<br><span class="small zh">{{ $m->lunar_tao }}</span>@endif</td>
            <td>{{ $m->tgl_vtotal ? __('Yes') : '' }}</td>
            <td>{{ __('status.'.$m->status) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
@if ($total > $members->count())
    <p class="note">{{ __('Showing the first :n of :total members.', ['n' => $members->count(), 'total' => $total]) }}</p>
@endif
</body>
</html>
