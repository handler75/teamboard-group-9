<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly ActivityRecorder $activityRecorder) {}

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->with('department')->orderBy('name')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'user' => null,
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['sometimes', Rule::in([User::ROLE_ADMIN, User::ROLE_EMPLOYEE])],
            'roles' => ['sometimes', 'array', 'min:1'],
            'roles.*' => ['required', 'string', Rule::exists('roles', 'slug')],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $roleSlugs = $this->validatedRoleSlugs($validated);
        $validated['role'] = in_array('system-administrator', $roleSlugs, true)
            ? User::ROLE_ADMIN
            : User::ROLE_EMPLOYEE;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        unset($validated['roles']);

        $user = User::create($validated);
        $user->syncRoleSlugs($roleSlugs);
        $this->activityRecorder->record('account.created', $user, "Created a {$user->role} account for {$user->name}.");

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'The account was created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['sometimes', Rule::in([User::ROLE_ADMIN, User::ROLE_EMPLOYEE])],
            'roles' => ['sometimes', 'array', 'min:1'],
            'roles.*' => ['required', 'string', Rule::exists('roles', 'slug')],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $roleSlugs = $this->validatedRoleSlugs($validated);
        $validated['role'] = in_array('system-administrator', $roleSlugs, true)
            ? User::ROLE_ADMIN
            : User::ROLE_EMPLOYEE;
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : $user->is_active;

        if (Department::query()->where('head_user_id', $user->id)->exists()
            && ($validated['role'] !== User::ROLE_EMPLOYEE || ! $validated['is_active'])) {
            throw ValidationException::withMessages([
                'role' => 'Assign a new department head before changing this account role or status.',
            ]);
        }

        $isRemainingAdmin = $user->isAdmin()
            && $user->is_active
            && (! in_array('system-administrator', $roleSlugs, true) || ! $validated['is_active']);

        if ($isRemainingAdmin) {
            if ($user->is(auth()->user())) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot remove your own administrator access or deactivate your account.',
                ]);
            }

            $this->ensureAnotherAdministratorRemains($user);
        }

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        unset($validated['roles']);
        $user->update($validated);
        $user->syncRoleSlugs($roleSlugs);
        $this->activityRecorder->record('account.updated', $user, "Updated the account for {$user->name}.");

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'The account was updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            throw ValidationException::withMessages([
                'account' => 'You cannot delete the account you are currently using.',
            ]);
        }

        if ($user->isAdmin() && $user->is_active) {
            $this->ensureAnotherAdministratorRemains($user);
        }

        $this->activityRecorder->record('account.deleted', $user, "Deleted the account for {$user->name}.");
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'The account was deleted.');
    }

    private function ensureAnotherAdministratorRemains(User $user): void
    {
        $otherActiveAdmins = User::query()
            ->whereKeyNot($user->getKey())
            ->where(function ($query): void {
                $query->where('role', User::ROLE_ADMIN)
                    ->orWhereHas('roles', fn ($roles) => $roles->where('slug', 'system-administrator'));
            })
            ->where('is_active', true)
            ->count();

        if ($otherActiveAdmins === 0) {
            throw ValidationException::withMessages([
                'role' => 'At least one active administrator account must remain.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, string>
     */
    private function validatedRoleSlugs(array $validated): array
    {
        if (isset($validated['roles'])) {
            $roleSlugs = array_values(array_unique($validated['roles']));

            if (! in_array('system-administrator', $roleSlugs, true)
                && ! in_array(User::ROLE_EMPLOYEE, $roleSlugs, true)) {
                $roleSlugs[] = User::ROLE_EMPLOYEE;
            }

            return $roleSlugs;
        }

        if (($validated['role'] ?? User::ROLE_EMPLOYEE) === User::ROLE_ADMIN) {
            return ['system-administrator'];
        }

        return [User::ROLE_EMPLOYEE];
    }
}
