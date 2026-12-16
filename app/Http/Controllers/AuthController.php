<?php

namespace App\Http\Controllers;

use App\Services\DashboardNotificationService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $allowedLanguages = [
            'Jerman',
            'Korea',
            'Spanyol',
            'Indonesia/BIPA',
            'Rusia',
            'Mandarin',
            'Arab',
            'Prancis',
            'Italia',
            'Belanda',
            'Inggris',
            'Jepang',
        ];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'language' => ['required', 'string', 'in:'.implode(',', $allowedLanguages)],
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = new User;

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->language = $validated['language'];

        $user->password = Hash::make(
            $validated['password']
        );

        $user->role = 'murid';

        // Menunggu pemberian akses dari WRM
        $user->is_active = false;

        $user->access_expires_at = null;

        $user->save();

        return redirect()->route('login')
            ->with(
                'success',
                'Registrasi berhasil. Silakan tunggu persetujuan administrator.'
            );
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (
            ! Auth::attempt(
                $credentials,
                $request->boolean('remember')
            )
        ) {
            return back()->withErrors([
                'email' => 'Email atau password salah.',
            ])->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user->hasActiveAccess()) {

            $message = $user->accessStatus() === 'expired'
                ? 'Masa akses akun telah habis. Hubungi WRM.'
                : 'Akun belum diberikan akses atau telah dinonaktifkan.';

            Auth::logout();

            $request->session()->invalidate();

            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'email' => $message,
                ]);
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
