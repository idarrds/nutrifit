<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function formLink()
    {
        return view('auth.forgot');
    }

    public function kirimLink(Request $r)
    {
        $d = $r->validate(['email' => ['required', 'email']], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email belum benar.',
        ]);

        $user = DB::table('users')->where('email', $d['email'])->where('status', 'aktif')->first();

        if ($user) {
            $token = Str::random(64);
            DB::transaction(function () use ($user, $token) {
                // Tautan lama dinonaktifkan; yang disimpan hanya hash token
                DB::table('password_resets')->where('user_id', $user->id)->whereNull('dipakai_pada')->update(['dipakai_pada' => now()]);
                DB::table('password_resets')->insert([
                    'user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'kedaluwarsa_pada' => now()->addHour(),
                ]);
            });

            $tautan = route('password.reset', ['token' => $token]);
            try {
                Mail::raw(
                    "Halo {$user->nama_lengkap},\n\nKami menerima permintaan untuk mengatur ulang kata sandi akun Nutrifit-mu. "
                    . "Buka tautan ini dalam 60 menit:\n\n{$tautan}\n\n"
                    . "Jika bukan kamu yang meminta, abaikan email ini. Kata sandimu tidak berubah.\n\nSalam,\nTim Nutrifit",
                    fn ($m) => $m->to($user->email)->subject('Atur ulang kata sandi Nutrifit')
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Pesan sama untuk email terdaftar maupun tidak, agar email orang lain tidak bisa ditebak
        return back()->with('ok', 'Jika email itu terdaftar, tautan untuk membuat kata sandi baru sudah dikirim. Periksa kotak masukmu.');
    }

    public function formReset(string $token)
    {
        if (! $this->cari($token)) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Tautan sudah tidak berlaku. Minta tautan baru di bawah ini.']);
        }

        return view('auth.reset', compact('token'));
    }

    public function reset(Request $r)
    {
        $d = $r->validate([
            'token'    => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required'  => 'Kata sandi baru wajib diisi.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
        ]);

        $row = $this->cari($d['token']);
        if (! $row) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Tautan sudah tidak berlaku. Minta tautan baru di bawah ini.']);
        }

        DB::transaction(function () use ($row, $d) {
            DB::table('users')->where('id', $row->user_id)->update(['password_hash' => Hash::make($d['password'])]);
            DB::table('password_resets')->where('user_id', $row->user_id)->whereNull('dipakai_pada')->update(['dipakai_pada' => now()]);
        });

        return redirect()->route('login')->with('ok', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');
    }

    private function cari(string $token): ?object
    {
        return DB::table('password_resets')->where('token_hash', hash('sha256', $token))
            ->whereNull('dipakai_pada')->where('kedaluwarsa_pada', '>', now())->first();
    }
}