<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Language + theme preference; works for guests (session) and signed-in users (stored on the account). */
class AppearanceController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'locale' => ['nullable', Rule::in(SetLocale::LOCALES)],
            'theme' => ['nullable', Rule::in(['light', 'dark'])],
        ]);
        $data = array_filter($data);

        if (isset($data['locale'])) {
            $request->session()->put('locale', $data['locale']);
        }
        $request->user()?->update($data);

        if ($request->header('X-Inertia')) {
            return back();
        }

        return response()->json(['ok' => true]);
    }
}
