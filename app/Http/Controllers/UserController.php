<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Mail\WelcomeUserMail;
use App\Models\User;
use App\Services\Hierarchy;
use App\Support\Paginated;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $actor = $request->user();
        $search = trim((string) $request->query('search', ''));
        $role = $request->query('role');
        $role = is_numeric($role) ? (int) $role : null;

        $users = User::query()->with(['vihara', 'pandita'])
            ->where('role', '<=', $actor->role->value) // accounts above your level are not shown
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($role !== null, fn ($q) => $q->where('role', $role))
            ->orderBy('name')
            ->paginate(Paginated::perPage($request->integer('per_page') ?: null, [5, 10, 25, 50]))
            ->withQueryString();

        return Inertia::render('Users/Index', [
            'users' => Paginated::from($users, fn (User $u) => [
                'id' => $u->id, 'name' => $u->name, 'initials' => $u->initials, 'email' => $u->email,
                'role' => $u->role->value, 'role_label' => $u->role->label(),
                'vihara_id' => $u->vihara_id, 'vihara' => $u->vihara?->nama_vihara,
                'pandita_id' => $u->pandita_id, 'pandita' => $u->pandita?->nama_pandita,
                'last_login_at' => $u->last_login_at?->toDateString(), 'is_self' => $u->id === $actor->id,
            ]),
            'filters' => ['search' => $search, 'role' => $role],
            'roles' => Role::optionsFor($actor->role),
            'tree' => Hierarchy::tree(),
            'panditas' => Hierarchy::panditas(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $invite = $request->boolean('invite');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', 'integer', Rule::in(array_column(Role::optionsFor($actor->role), 'value'))],
            'vihara_id' => ['nullable', 'integer', 'exists:viharas,id'],
            'pandita_id' => ['nullable', 'integer', 'exists:panditas,id'],
            'password' => [$invite ? 'nullable' : 'required', PasswordRule::min(8)],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'role' => $data['role'],
            'vihara_id' => $data['vihara_id'] ?? null,
            'pandita_id' => $data['pandita_id'] ?? null,
            'locale' => app()->getLocale(),
            'password' => $invite ? Str::random(40) : $data['password'],
        ]);

        if ($invite) {
            Mail::to($user->email)->send(new WelcomeUserMail($user, Password::broker()->createToken($user)));

            return back()->with('toast', Toast::ok(__('Invitation sent to :email.', ['email' => $user->email])));
        }

        return back()->with('toast', Toast::ok(__(':name has been added.', ['name' => $user->name])));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->role->canManage($user->role), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'integer', Rule::in(array_column(Role::optionsFor($actor->role), 'value'))],
            'vihara_id' => ['nullable', 'integer', 'exists:viharas,id'],
            'pandita_id' => ['nullable', 'integer', 'exists:panditas,id'],
        ]);

        // nobody can lock themselves out by changing their own role
        if ($user->id === $actor->id) {
            $data['role'] = $actor->role->value;
        }

        if ($this->isLastDeveloper($user) && (int) $data['role'] !== Role::Developer->value) {
            throw ValidationException::withMessages(['role' => __('At least one Developer account must remain.')]);
        }

        $user->update([...$data, 'email' => Str::lower(trim($data['email']))]);

        return back()->with('toast', Toast::ok(__(':name has been updated.', ['name' => $user->name])));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_if($user->id === $actor->id, 403);
        abort_unless($actor->role->canManage($user->role), 404);

        if ($this->isLastDeveloper($user)) {
            return back()->with('toast', Toast::error(__('At least one Developer account must remain.')));
        }

        $user->delete();

        return back()->with('toast', Toast::ok(__(':name has been deleted.', ['name' => $user->name])));
    }

    public function sendReset(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->role->canManage($user->role), 404);

        $status = Password::sendResetLink(['email' => $user->email]);

        return back()->with('toast', $status === Password::RESET_LINK_SENT
            ? Toast::ok(__('Password reset link sent to :email.', ['email' => $user->email]))
            : Toast::error(__($status)));
    }

    private function isLastDeveloper(User $user): bool
    {
        return $user->role === Role::Developer && User::where('role', Role::Developer->value)->count() <= 1;
    }
}
