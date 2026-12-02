@extends('emails.layout')
@php($subject = \App\Support\Bi::subject('Member list from :app', ['app' => config('app.name')]))
@section('title', $subject)
@section('preheader', \App\Support\Bi::subject(':n members attached.', ['n' => $count]))
@section('content')
    @include('emails._bi', ['k' => 'Your member list is ready', 'tag' => 'h1', 'style' => 'margin:0 0 4px 0;font-size:24px;line-height:1.25;font-weight:650;letter-spacing:-0.02em;color:#1d2230;', 'zhStyle' => 'margin:0 0 20px 0;font-size:16px;line-height:1.3;font-weight:600;color:#6b7080;'])
    @include('emails._bi', ['k' => 'A list of :n members has been shared with you.', 'r' => ['n' => $count], 'style' => 'margin:0 0 2px 0;', 'zhStyle' => 'margin:0 0 20px 0;font-size:14px;color:#6b7080;'])
    @if ($note)
        <div style="margin:0 0 22px 0;padding:12px 16px;border-left:4px solid #e0850b;background:#fff8eb;border-radius:0 10px 10px 0;color:#43423c;font-style:italic;">{{ $note }}</div>
    @endif
    @if (count($summaryId))
        <p class="muted" style="margin:0 0 6px 0;font-size:13px;color:#6b7080;">{{ \App\Support\Bi::t('Filters applied')['id'] }} · {{ \App\Support\Bi::t('Filters applied')['zh'] }}</p>
        <p class="ink" style="margin:0 0 2px 0;font-size:14px;">{{ implode(' · ', $summaryId) }}</p>
        <p class="muted" style="margin:0 0 22px 0;font-size:13px;color:#6b7080;">{{ implode(' · ', $summaryZh) }}</p>
    @endif
    <p class="muted" style="margin:0 0 6px 0;font-size:13px;color:#6b7080;">{{ \App\Support\Bi::t('Attachments')['id'] }} · {{ \App\Support\Bi::t('Attachments')['zh'] }}</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="box" style="margin:0 0 22px 0;border:1px solid #e7e4dd;background:#faf9f7;border-radius:10px;">
        @foreach ($fileNames as $n)
            <tr><td style="padding:10px 16px;font-size:14px;" class="ink">📎 {{ $n }}</td></tr>
        @endforeach
    </table>
    @include('emails._bi', ['k' => 'This file contains personal data. Please share it only with people who need it and delete it when you are done.', 'class' => 'muted', 'style' => 'margin:0 0 2px 0;font-size:13px;color:#6b7080;', 'zhStyle' => 'margin:0;font-size:12px;color:#8a8d99;'])
@endsection
