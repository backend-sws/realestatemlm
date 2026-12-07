<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterAssociateRequest;
use App\Http\Requests\Auth\RegisterCustomerRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}
