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