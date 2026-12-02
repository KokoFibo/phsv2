<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', config('app.name'))</title>
    <style>
        body { margin: 0; padding: 0; background: #f6f5f2; }
        a { color: #c26606; }
        @media (prefers-color-scheme: dark) {
            body, .bg-page { background: #0f121a !important; }
            .card { background: #181c27 !important; border-color: #2a3042 !important; }
            .ink { color: #eceef4 !important; }
            .muted { color: #959bb0 !important; }
            .box { background: #11141d !important; border-color: #2a3042 !important; }
        }
        @media (max-width: 620px) { .px { padding-left: 22px !important; padding-right: 22px !important; } }
    </style>
</head>
<body style="margin:0;padding:0;background:#f6f5f2;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">@yield('preheader')</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="bg-page" style="background:#f6f5f2;">
    <tr>
        <td align="center" style="padding:32px 12px;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">
                <tr>
                    <td style="padding:0 4px 18px 4px;font-family:'Segoe UI','PingFang TC','Microsoft JhengHei',Helvetica,Arial,sans-serif;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                            <td style="padding-right:12px;"><img src="{{ asset('images/Logo_PHS_200x200.png') }}" width="40" height="40" alt="" style="display:block;border-radius:20px;background:#fff;"></td>
                            <td class="ink" style="font-size:16px;font-weight:600;color:#1d2230;letter-spacing:-0.01em;">Pelita Hati Suci<br><span class="muted" style="font-size:12px;font-weight:400;color:#6b7080;">{{ \App\Support\Bi::t('Member records')['id'] }} · {{ \App\Support\Bi::t('Member records')['zh'] }}</span></td>
                        </tr></table>
                    </td>
                </tr>
                <tr>
                    <td class="card" style="background:#ffffff;border:1px solid #e7e4dd;border-radius:16px;overflow:hidden;">
                        <div style="height:5px;background:linear-gradient(90deg,#e0850b,#f1b24a);"></div>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td class="px" style="padding:34px 40px 36px 40px;font-family:'Segoe UI','PingFang TC','Microsoft JhengHei',Helvetica,Arial,sans-serif;font-size:15px;line-height:1.65;color:#1d2230;">
                                    @yield('content')
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" class="muted" style="padding:22px 12px 0 12px;font-family:'Segoe UI','PingFang TC','Microsoft JhengHei',Helvetica,Arial,sans-serif;font-size:12px;line-height:1.6;color:#6b7080;">
                        @yield('footer')
                        <div>© {{ date('Y') }} Pelita Hati Suci</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
