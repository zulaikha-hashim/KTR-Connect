<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): InertiaResponse|RedirectResponse
    {
        if ($request->user()) {
            return $this->redirectForRole($request->user()->role);
        }

        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return $this->redirectForRole($request->user()->role);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $email = Str::lower($validated['email']);
        $rateLimitKey = Str::transliterate($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many sign-in attempts. Try again in ' . RateLimiter::availableIn($rateLimitKey) . ' seconds.',
            ]);
        }

        $credentials = [
            'email' => $email,
            'password' => $validated['password'],
            'role' => $validated['role'],
        ];

        if ($validated['role'] === 'student') {
            $credentials['account_status'] = 'active';
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($rateLimitKey, 60);

            throw ValidationException::withMessages([
                'email' => 'The credentials or selected account type are invalid.',
            ]);
        }

        RateLimiter::clear($rateLimitKey);
        $request->session()->regenerate();

        return $this->redirectForRole($request->user()->role)
            ->with('authStatus', 'Successfully logged in.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('authStatus', 'Successfully logged out.');
    }

    public function redirectToDashboard(Request $request): RedirectResponse
    {
        return $this->redirectForRole($request->user()->role);
    }

    private function redirectForRole(string $role): RedirectResponse
    {
        $route = match ($role) {
            'student' => 'student.dashboard',
            'staff' => 'staff.dashboard',
            'admin' => 'admin.dashboard',
            default => abort(403),
        };

        return redirect()->route($route);
    }
}
