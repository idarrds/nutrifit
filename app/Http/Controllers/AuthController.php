<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    public function login(Request $r)
    {
        $cred = $r->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email belum benar.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt($cred)) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok. Periksa lagi lalu coba masuk.'])->onlyInput('email');
        }

        $r->session()->regenerate();
        DB::table('users')->where('id', Auth::id())->update(['last_login_at' => now()]);

        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $r)
    {
        $d = $r->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'email'        => ['required', 'email', 'max:190', 'unique:users,email'],
            'password'     => ['required', 'string', 'min:8'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email belum benar.',
            'email.unique'          => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.required'     => 'Kata sandi wajib diisi.',
            'password.min'          => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = DB::transaction(function () use ($d) {
            $user = User::create([
                'nama_lengkap'          => $d['nama_lengkap'],
                'email'                 => $d['email'],
                'password_hash'         => Hash::make($d['password']),
                'syarat_disetujui_pada' => now(),
            ]);
            // Target awal (bisa diubah nanti di Pengaturan)
            DB::table('user_goals')->insert([
                'user_id' => $user->id, 'kalori_target' => 1850, 'protein_target_g' => 95,
                'karbo_target_g' => 210, 'lemak_target_g' => 60, 'berat_target_kg' => null,
                'berlaku_mulai' => today()->toDateString(),
            ]);
            DB::table('user_streaks')->insert(['user_id' => $user->id]);

            return $user;
        });

        Auth::login($user);
        $r->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}