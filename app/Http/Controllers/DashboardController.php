<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['tanggal' => ['nullable', 'date']]);

        $uid     = Auth::id();
        $tgl     = Carbon::parse($r->query('tanggal', today()->toDateString()))->startOfDay();
        $tanggal = $tgl->toDateString();
        $goal    = Gizi::goalFor($uid, $tanggal);

        $entries = DB::table('meal_entries')->where('user_id', $uid)->where('tanggal', $tanggal)
            ->get()->keyBy('waktu_makan');
        $items = DB::table('meal_entry_items')->whereIn('meal_entry_id', $entries->pluck('id')->all())
            ->get()->groupBy('meal_entry_id');

        $sum = DB::table('v_daily_nutrition')->where('user_id', $uid)->where('tanggal', $tanggal)->first();
        $total = [
            'kalori'  => (float) ($sum->total_kalori ?? 0),
            'protein' => (float) ($sum->total_protein_g ?? 0),
            'karbo'   => (float) ($sum->total_karbo_g ?? 0),
            'lemak'   => (float) ($sum->total_lemak_g ?? 0),
        ];

        $insight = DB::table('daily_insights')->where('user_id', $uid)->where('tanggal', $tanggal)->first();

        // Tren 7 hari
        $harian = DB::table('v_daily_nutrition')->where('user_id', $uid)
            ->whereBetween('tanggal', [$tgl->copy()->subDays(6)->toDateString(), $tanggal])
            ->pluck('total_kalori', 'tanggal');
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $tgl->copy()->subDays($i);
            $v = $harian[$d->toDateString()] ?? null;
            $trend[] = [
                'label' => ($i === 0 && $tanggal === today()->toDateString()) ? 'Hari ini' : $d->locale('id')->isoFormat('ddd'),
                'value' => is_null($v) ? null : (float) $v,
            ];
        }
        $nilai = collect($trend)->pluck('value')->filter(fn ($v) => ! is_null($v));
        $rata  = $nilai->isEmpty() ? 0 : $nilai->avg();

        $jam = now()->hour;
        $sapaan = $jam < 11 ? 'pagi' : ($jam < 15 ? 'siang' : ($jam < 18 ? 'sore' : 'malam'));

        return view('dashboard', compact('tgl', 'tanggal', 'goal', 'entries', 'items', 'total', 'insight', 'trend', 'rata', 'sapaan'));
    }
}