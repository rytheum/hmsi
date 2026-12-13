<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $member = Member::query()
            ->where('nim', $credentials['login'])
            ->orWhere('email', $credentials['login'])
            ->first();

        if (! $member || ! Hash::check($credentials['password'], $member->password)) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'NIM/Email atau password salah.']);
        }

        Auth::login($member, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditLog::create([
            'user_id' => $member->id,
            'entity' => 'members',
            'entity_id' => $member->id,
            'action' => 'login',
            'diff' => ['ip' => $request->ip()],
            'changed_at' => now(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function agreeTataTertib(Request $request): RedirectResponse
    {
        $request->validate([
            'agreed' => ['accepted'],
        ]);

        $member = $request->user();
        $member->update(['agreed_tata_tertib' => true]);

        return back()->with('success', 'Persetujuan Tata Tertib HMSI telah dicatat.');
    }

    public function showChangePassword(): View
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $member = $request->user();
        $member->update(['password' => $data['password']]);

        AuditLog::create([
            'user_id' => $member->id,
            'entity' => 'members',
            'entity_id' => $member->id,
            'action' => 'updated',
            'diff' => ['new' => ['password' => 'diperbarui']],
            'changed_at' => now(),
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
