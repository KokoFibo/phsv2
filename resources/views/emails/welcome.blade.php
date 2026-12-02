@extends('emails.layout')
@php($subject = \App\Support\Bi::subject('You have been invited to :app', ['app' => config('app.name')]))
@section('title', $subject)
@section('preheader', \App\Support\Bi::subject('Set your password to activate your account.'))
@section('content')
    @include('emails._bi', ['k' => 'Welcome aboard', 'tag' => 'h1', 'style' => 'margin:0 0 4px 0;font-size:24px;line-height:1.25;font-weight:650;letter-spacing:-0.02em;color:#1d2230;', 'zhStyle' => 'margin:0 0 20px 0;font-size:16px;line-height:1.3;font-weight:600;color:#6b7080;'])
    @include('emails._bi', ['k' => 'An account has been created for you on :app.', 'r' => ['app' => config('app.name')], 'style' => 'margin:0 0 2px 0;', 'zhStyle' => 'margin:0 0 20px 0;font-size:14px;color:#6b7080;'])
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="box" style="margin:0 0 26px 0;border:1px solid #e7e4dd;background:#faf9f7;border-radius:10px;">
        <tr>
            <td style="padding:12px 16px;font-size:13px;color:#6b7080;" class="muted">{{ \App\Support\Bi::t('Your role')['id'] }} · {{ \App\Support\Bi::t('Your role')['zh'] }}</td>
            <td style="padding:12px 16px;font-size:14px;font-weight:600;text-align:right;" class="ink">{{ $user->role->label('id') }} · {{ $user->role->label('zh_TW') }}</td>
        </tr>
    </table>
    @include('emails._bi', ['k' => 'Choose a password to activate your account and sign in.', 'style' => 'margin:0 0 2px 0;', 'zhStyle' => 'margin:0 0 24px 0;font-size:14px;color:#6b7080;'])
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 26px 0;"><tr>
        <td style="border-radius:10px;background:#c26606;"><a href="{{ $url }}" style="display:inline-block;padding:13px 26px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:10px;">{{ \App\Support\Bi::t('Set my password')['id'] }} · {{ \App\Support\Bi::t('Set my password')['zh'] }}</a></td>
    </tr></table>
    @include('emails._bi', ['k' => 'This link is valid for :hours hours.', 'r' => ['hours' => $hours], 'class' => 'muted', 'style' => 'margin:0 0 2px 0;font-size:13px;color:#6b7080;', 'zhStyle' => 'margin:0 0 22px 0;font-size:12px;color:#8a8d99;'])
    <div class="box" style="border:1px solid #e7e4dd;background:#faf9f7;border-radius:10px;padding:12px 14px;font-size:12px;color:#6b7080;word-break:break-all;">
        {{ \App\Support\Bi::t('Button not working? Paste this link into your browser:')['id'] }}<br>
        <span style="color:#8a8d99;">{{ \App\Support\Bi::t('Button not working? Paste this link into your browser:')['zh'] }}</span><br>
        <a href="{{ $url }}">{{ $url }}</a>
    </div>
@endsection
