<?php

namespace App\Http\Controllers;

use App\Models\MasterUser;
use App\Traits\LogsActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    use LogsActivity;

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isDevice()
                ? redirect()->route('v1.kiosk.index')
                : redirect()->route('v1.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identity' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = MasterUser::with('userGroup')
            ->where('nomer_induk', $credentials['identity'])
            ->orWhere('notif_mail', $credentials['identity'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('identity'))
                ->withErrors(['identity' => 'Nomor Induk / Email atau password tidak sesuai.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        self::logAudit('LOGIN', 'Login berhasil ke sistem.', $user->nama_lengkap);

        if ($user->isDevice()) {
            return redirect()->route('v1.kiosk.index');
        }

        return redirect()->intended(route('v1.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            self::logAudit('LOGOUT', 'Logout dari sistem.', $user->nama_lengkap);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
