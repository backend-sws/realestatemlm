<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserManagementService;
use App\Traits\NormalizesContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    use NormalizesContact;

    public function __construct(
        private readonly UserManagementService $userService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $roleFilter = $request->string('role')->toString();
        $statusFilter = $request->string('status')->toString();

        return view('admin.users.index', [
            'users' => $this->userService->listUsers($search, $roleFilter, $statusFilter),
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('mobile')) {
            $normalized = $this->normalizeMobile((string) $request->input('mobile'));
            if ($normalized !== null) {
                $request->merge(['mobile' => $normalized]);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in(array_map(static fn (UserRole $r): string => $r->value, UserRole::cases()))],
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        $result = $this->userService->createUser($request->user(), $validated);

        return $this->respondWithResult($request, $result, 'admin.users.index');
    }

    public function show(User $user): View
    {
        return view('admin.users.show', $this->userService->getUserProfile($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($request->filled('mobile')) {
            $normalized = $this->normalizeMobile((string) $request->input('mobile'));
            if ($normalized !== null) {
                $request->merge(['mobile' => $normalized]);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'mobile')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in(array_map(static fn (UserRole $r): string => $r->value, UserRole::cases()))],
            'status' => ['required', 'string', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $this->userService->updateUser($request->user(), $user, $validated);

        return $this->respondWithResult($request, $result, 'admin.users.show', ['user' => $user->id]);
    }

    public function impersonate(Request $request, User $user): RedirectResponse
    {
        $result = $this->userService->startImpersonation($request->user(), $user);
        $redirectRoute = $result->data['redirect_route'] ?? 'admin.dashboard';

        return $this->respondWithResult($request, $result, $redirectRoute);
    }

    public function stopImpersonation(Request $request): RedirectResponse
    {
        $result = $this->userService->stopImpersonation($request->user());

        return $this->respondWithResult($request, $result, 'admin.users.index');
    }
}
