<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterAssociateRequest;
use App\Http\Requests\Auth\RegisterCustomerRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $result = $this->authService->login(
            $request->only(['email', 'password']),
            $request->boolean('remember'),
        );

        if (! $result->success) {
            return $this->respondWithResult($request, $result);
        }

        $redirectRoute = $result->data['redirect_route'] ?? 'admin.dashboard';

        return $this->respondWithResult($request, $result, $redirectRoute);
    }

    public function showRegister(Request $request): View
    {
        return view('auth.register', [
            'prefilledSponsor' => $request->query('ref') ?: $request->session()->get('referral_code'),
        ]);
    }

    public function register(RegisterAssociateRequest $request): RedirectResponse
    {
        $result = $this->authService->registerAssociate(
            $request->safe()->only(['name', 'email', 'mobile', 'sponsor_code', 'password']),
        );

        return $this->respondWithResult($request, $result, 'associate.dashboard');
    }

    public function showCustomerRegister(Request $request): View
    {
        return view('auth.customer-register', [
            'prefilledReferral' => $request->query('ref') ?: $request->session()->get('referral_code'),
        ]);
    }

    public function registerCustomer(RegisterCustomerRequest $request): RedirectResponse
    {
        $result = $this->authService->registerCustomer(
            $request->safe()->only(['name', 'email', 'mobile', 'referral_code', 'password']),
        );

        return $this->respondWithResult($request, $result, 'customer.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $result = $this->authService->logout();

        return $this->respondWithResult($request, $result, 'landing');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink([
            'email' => strtolower(trim((string) $validated['email'])),
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('toast', [
                'type' => 'success',
                'message' => __($status),
            ]);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)])
            ->with('toast', [
                'type' => 'error',
                'message' => __($status),
            ]);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                AuditLog::query()->create([
                    'actor_id' => $user->id,
                    'action' => 'USER_PASSWORD_RESET',
                    'entity_type' => User::class,
                    'entity_id' => $user->id,
                    'reason' => 'Self-service password reset completed via email token',
                    'ip_address' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 500),
                ]);

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('toast', [
                    'type' => 'success',
                    'message' => __($status),
                ]);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)])
            ->with('toast', [
                'type' => 'error',
                'message' => __($status),
            ]);
    }
}
