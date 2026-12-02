{{-- Bilingual line: Indonesian, then Traditional Chinese below it. Params: k (key), r (replacements), tag, style, zhStyle --}}
@php
    $b = \App\Support\Bi::t($k, $r ?? []);
    $tag = $tag ?? 'p';
@endphp
<{{ $tag }} class="{{ $class ?? 'ink' }}" style="{{ $style ?? '' }}">{{ $b['id'] }}</{{ $tag }}>
<{{ $tag }} class="muted" style="{{ $zhStyle ?? 'margin:0 0 18px 0;font-size:13px;color:#6b7080;' }}">{{ $b['zh'] }}</{{ $tag }}>
