<?php

namespace App\Http\Controllers;

use App\Services\Hierarchy;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Settings/Index', [
            'tree' => Hierarchy::tree(),
            'panditas' => Hierarchy::panditas(),
        ]);
    }

    public function profile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->id)],
        ]);

        $request->user()->update($data);

        return back()->with('toast', Toast::ok(__('Profile updated.')));
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('toast', Toast::ok(__('Password updated.')));
    }

    public function preferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'vihara_id' => ['nullable', 'integer', 'exists:viharas,id'],
            'pandita_id' => ['nullable', 'integer', 'exists:panditas,id'],
        ]);

        $request->user()->update($data);

        return back()->with('toast', Toast::ok(__('Defaults saved.')));
    }
}
