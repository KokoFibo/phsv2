<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string,mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'locale' => app()->getLocale(),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'initials' => $user->initials,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'locale' => $user->locale,
                    'theme' => $user->theme,
                    'vihara_id' => $user->vihara_id,
                    'pandita_id' => $user->pandita_id,
                ] : null,
            ],
            'abilities' => $user ? [
                'data' => $user->role->value >= 1,
                'master' => $user->role->value >= 2,
                'users' => $user->role->value >= 2,
                'import' => $user->role->value >= 3,
                'archive' => $user->role->value >= 2,
            ] : [],
            'flash' => [
                'toast' => fn () => $request->session()->get('toast'),
                'import' => fn () => $request->session()->get('import'),
            ],
        ];
    }
}
