<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Gizi
{
    public const WAKTU = [
        'sarapan'     => 'Sarapan',
        'makan_siang' => 'Makan Siang',
        'makan_malam' => 'Makan Malam',
        'camilan'     => 'Camilan',
    ];

    public const HARI = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
    ];

    /** Format angka gaya Indonesia: 1.340 / 62,4 */
    public static function id($n, int $desimal = 0): string
    {
        return number_format((float) $n, $desimal, ',', '.');
    }

    /** "07:30:00" -> "07.30" */
    public static function jam(?string $t): string
    {
        return $t ? str_replace(':', '.', substr($t, 0, 5)) : '';
    }

    /** "Rp 79.000" */
    public static function rupiah($n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }

    /** Target yang berlaku pada tanggal tertentu (fallback: target paling awal). */
    public static function goalFor(int $uid, string $tanggal): object
    {
        $g = DB::table('user_goals')->where('user_id', $uid)
            ->where('berlaku_mulai', '<=', $tanggal)->orderByDesc('berlaku_mulai')->first()
            ?? DB::table('user_goals')->where('user_id', $uid)->orderBy('berlaku_mulai')->first();

        return $g ?? (object) [
            'kalori_target' => 1850, 'protein_target_g' => 95,
            'karbo_target_g' => 210, 'lemak_target_g' => 60, 'berat_target_kg' => null,
        ];
    }

    /** Langganan premium yang sedang aktif (atau null). */
    public static function langgananAktif(int $uid): ?object
    {
        return DB::table('v_active_subscription')->where('user_id', $uid)
            ->orderByDesc('berakhir_pada')->first();
    }

    /** Kirim notifikasi (dilewati bila notifikasi dengan judul sama masih belum dibaca). */
    public static function beriTahu(int $userId, string $tipe, string $judul, ?string $isi = null, ?string $tautan = null): void
    {
        $ada = DB::table('notifications')->where('user_id', $userId)->where('tipe', $tipe)
            ->where('judul', $judul)->whereNull('dibaca_pada')->exists();
        if ($ada) {
            return;
        }
        DB::table('notifications')->insert([
            'user_id' => $userId, 'tipe' => $tipe, 'judul' => $judul, 'isi' => $isi, 'tautan' => $tautan,
        ]);
    }

    /** Perbarui runtutan pencatatan (dipanggil saat mencatat makanan untuk hari ini). */
    public static function touchStreak(int $uid, string $tanggal): void
    {
        $today = today()->toDateString();
        if ($tanggal !== $today) {
            return;
        }
        $s = DB::table('user_streaks')->where('user_id', $uid)->first();
        if (! $s) {
            DB::table('user_streaks')->insert([
                'user_id' => $uid, 'streak_saat_ini' => 1, 'streak_terbaik' => 1, 'terakhir_mencatat' => $today,
            ]);
            return;
        }
        if ($s->terakhir_mencatat === $today) {
            return;
        }
        $cur = $s->terakhir_mencatat === today()->subDay()->toDateString() ? $s->streak_saat_ini + 1 : 1;
        DB::table('user_streaks')->where('user_id', $uid)->update([
            'streak_saat_ini' => $cur,
            'streak_terbaik' => max($cur, $s->streak_terbaik),
            'terakhir_mencatat' => $today,
        ]);
    }
}