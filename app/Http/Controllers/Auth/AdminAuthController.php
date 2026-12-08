<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $hasAdmin = User::query()->where('role', 'admin')->exists();

        return view('admin.auth.login', compact('hasAdmin'));
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $username = strtolower(trim($validated['username']));
        $ip = substr((string) $request->ip(), 0, 45);
        $since = now()->subMinutes(15);

        $failedByUser = LoginAttempt::query()
            ->where('username', $username)
            ->where('ip_address', $ip)
            ->where('success', false)
            ->where('created_at', '>', $since)
            ->count();

        $failedByIp = LoginAttempt::query()
            ->where('ip_address', $ip)
            ->where('success', false)
            ->where('created_at', '>', $since)
            ->count();

        if ($failedByUser >= 5 || $failedByIp >= 20) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Terlalu banyak percobaan gagal. Silakan coba lagi dalam 15 menit.']);
        }

        $user = User::query()
            ->where('username', $username)
            ->where('role', 'admin')
            ->first();

        $ok = $user && Hash::check($validated['password'], $user->password);

        LoginAttempt::query()->create([
            'username' => $username,
            'ip_address' => $ip,
            'success' => $ok,
            'created_at' => now(),
        ]);

        LoginAttempt::query()->where('created_at', '<', now()->subDay())->delete();

        if (! $ok) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau kata sandi salah.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Anda sudah keluar dari panel admin.');
    }

    /**
     * Setup akun admin awal sekali pakai (pengganti setup_admin.php).
     * Otomatis tertutup permanen setelah ada minimal 1 akun admin di database.
     */
    public function showSetup(): View|RedirectResponse
    {
        if (User::query()->where('role', 'admin')->exists()) {
            return redirect()->route('admin.login')->with('info', 'Akun admin sudah dibuat. Silakan login.');
        }

        $setupKeyConfigured = strlen((string) config('store.admin_setup_key')) >= 12;

        return view('admin.auth.setup', compact('setupKeyConfigured'));
    }

    public function storeSetup(Request $request): RedirectResponse
    {
        if (User::query()->where('role', 'admin')->exists()) {
            return redirect()->route('admin.login')->with('info', 'Akun admin sudah ada.');
        }

        $configuredKey = (string) config('store.admin_setup_key');
        if (strlen($configuredKey) < 12) {
            return back()->withErrors(['setup_key' => 'ADMIN_SETUP_KEY di file .env belum diatur (minimal 12 karakter).']);
        }

        $validated = $request->validate([
            'setup_key' => ['required', 'string'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => ['required', 'regex:/^[a-z0-9._]{4,20}$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! hash_equals($configuredKey, $validated['setup_key'])) {
            return back()->withInput()->withErrors(['setup_key' => 'Kode setup tidak cocok dengan ADMIN_SETUP_KEY di .env.']);
        }

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')->with('success', 'Akun admin pertama berhasil dibuat.');
    }
}
