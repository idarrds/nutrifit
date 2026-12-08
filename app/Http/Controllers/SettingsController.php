<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit()
    {
        $uid    = Auth::id();
        $goal   = Gizi::goalFor($uid, today()->toDateString());
        $profil = DB::table('user_profiles')->where('user_id', $uid)->first();
        $berat  = DB::table('weight_logs')->where('user_id', $uid)->orderByDesc('tanggal')->value('berat_kg');

        // Perkiraan kebutuhan kalori (Mifflin-St Jeor x faktor aktivitas)
        $saran = null;
        if ($profil && $profil->jenis_kelamin && $profil->tanggal_lahir && $profil->tinggi_cm && $profil->tingkat_aktivitas && $berat) {
            $umur   = Carbon::parse($profil->tanggal_lahir)->age;
            $bmr    = 10 * $berat + 6.25 * $profil->tinggi_cm - 5 * $umur + ($profil->jenis_kelamin === 'laki_laki' ? 5 : -161);
            $faktor = ['rendah' => 1.2, 'ringan' => 1.375, 'sedang' => 1.55, 'tinggi' => 1.725][$profil->tingkat_aktivitas];
            $saran  = (int) (round($bmr * $faktor / 50) * 50);
        }

        return view('settings.edit', compact('goal', 'profil', 'saran'));
    }

    public function update(Request $r)
    {
        // Terima koma desimal (62,4)
        foreach (['berat_target_kg', 'tinggi_cm'] as $k) {
            if ($r->filled($k)) {
                $r->merge([$k => str_replace(',', '.', (string) $r->input($k))]);
            }
        }

        $d = $r->validate([
            'kalori_target'     => ['required', 'integer', 'between:1000,5000'],
            'protein_target_g'  => ['required', 'integer', 'between:20,400'],
            'karbo_target_g'    => ['required', 'integer', 'between:50,800'],
            'lemak_target_g'    => ['required', 'integer', 'between:15,250'],
            'berat_target_kg'   => ['nullable', 'numeric', 'between:20,300'],
            'jenis_kelamin'     => ['nullable', Rule::in(['perempuan', 'laki_laki'])],
            'tanggal_lahir'     => ['nullable', 'date', 'before:today'],
            'tinggi_cm'         => ['nullable', 'numeric', 'between:100,250'],
            'tingkat_aktivitas' => ['nullable', Rule::in(['rendah', 'ringan', 'sedang', 'tinggi'])],
        ], [
            'kalori_target.required' => 'Target kalori wajib diisi.',
            'kalori_target.between'  => 'Target kalori harus antara 1.000 dan 5.000 kkal.',
            '*.integer'              => 'Isi dengan angka bulat.',
            '*.numeric'              => 'Isi dengan angka, mis. 62,4.',
            '*.between'              => 'Angka di luar rentang yang wajar.',
        ]);

        $uid = Auth::id();

        DB::transaction(function () use ($d, $uid) {
            // Satu baris target per tanggal berlaku: hari ini diperbarui, hari sebelumnya tetap sebagai riwayat.
            DB::table('user_goals')->updateOrInsert(
                ['user_id' => $uid, 'berlaku_mulai' => today()->toDateString()],
                [
                    'kalori_target'    => $d['kalori_target'],
                    'protein_target_g' => $d['protein_target_g'],
                    'karbo_target_g'   => $d['karbo_target_g'],
                    'lemak_target_g'   => $d['lemak_target_g'],
                    'berat_target_kg'  => $d['berat_target_kg'] ?? null,
                ]
            );

            DB::table('user_profiles')->updateOrInsert(
                ['user_id' => $uid],
                [
                    'jenis_kelamin'     => $d['jenis_kelamin'] ?? null,
                    'tanggal_lahir'     => $d['tanggal_lahir'] ?? null,
                    'tinggi_cm'         => $d['tinggi_cm'] ?? null,
                    'tingkat_aktivitas' => $d['tingkat_aktivitas'] ?? null,
                ]
            );
        });

        return redirect()->route('settings')->with('ok', 'Pengaturan tersimpan.');
    }
}