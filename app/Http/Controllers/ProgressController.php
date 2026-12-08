<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProgressController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['bulan' => ['nullable', 'date_format:Y-m']]);
        $uid  = Auth::id();
        $goal = Gizi::goalFor($uid, today()->toDateString());

        // Berat badan: 6 catatan terakhir
        $berat   = DB::table('weight_logs')->where('user_id', $uid)->orderByDesc('tanggal')->limit(6)->get()->reverse()->values();
        $terkini = $berat->last();
        $selisih = null;
        if ($terkini) {
            $awal = DB::table('weight_logs')->where('user_id', $uid)
                ->where('tanggal', '>=', Carbon::parse($terkini->tanggal)->subDays(30)->toDateString())
                ->orderBy('tanggal')->first();
            if ($awal && $awal->tanggal !== $terkini->tanggal) {
                $selisih = (float) $terkini->berat_kg - (float) $awal->berat_kg;
            }
        }
        $beratPoints = $berat->map(fn ($b) => [
            'label' => Carbon::parse($b->tanggal)->locale('id')->isoFormat('D MMM'),
            'value' => (float) $b->berat_kg,
        ])->all();

        // 4 minggu terakhir
        $minggu = DB::table('v_weekly_calories')->where('user_id', $uid)
            ->orderByDesc('minggu_mulai')->limit(4)->get()->map(function ($w) {
                $a = Carbon::parse($w->minggu_mulai)->locale('id');
                return (object) [
                    'rentang' => $a->isoFormat('D MMM') . ' – ' . $a->copy()->addDays(6)->isoFormat('D MMM'),
                    'rata'    => (float) $w->rata_kalori,
                ];
            });
        $rataMingguIni = $minggu->first()->rata ?? 0;

        $streak = DB::table('user_streaks')->where('user_id', $uid)->first();

        // Ringkasan bulanan
        $bulan  = Carbon::createFromFormat('Y-m-d', ($r->query('bulan') ?: today()->format('Y-m')) . '-01')->startOfDay();
        $awalB  = $bulan->toDateString();
        $akhirB = $bulan->copy()->endOfMonth()->toDateString();
        $hari   = DB::table('v_daily_nutrition')->where('user_id', $uid)->whereBetween('tanggal', [$awalB, $akhirB])->get();
        $jumlahHari = $bulan->isSameMonth(today()) ? today()->day : $bulan->daysInMonth;
        $sesuai = $hari->filter(fn ($h) => $h->kalori_target && $h->total_kalori <= $h->kalori_target * 1.05)->count();
        $rataProtein = $hari->isEmpty() ? 0 : $hari->avg('total_protein_g');
        $menu = DB::table('meal_entry_items as i')
            ->join('meal_entries as e', 'e.id', '=', 'i.meal_entry_id')
            ->join('foods as f', 'f.id', '=', 'i.food_id')
            ->where('e.user_id', $uid)->whereBetween('e.tanggal', [$awalB, $akhirB])
            ->groupBy('f.id', 'f.nama')->orderByRaw('COUNT(*) DESC')->limit(2)
            ->selectRaw('f.nama, COUNT(*) as n')->pluck('nama');

        return view('progress.index', compact(
            'goal', 'berat', 'terkini', 'selisih', 'beratPoints', 'minggu', 'rataMingguIni',
            'streak', 'bulan', 'sesuai', 'jumlahHari', 'rataProtein', 'menu', 'hari'
        ));
    }

    public function storeWeight(Request $r)
    {
        // Terima koma desimal ala Indonesia (62,4)
        $r->merge(['berat_kg' => str_replace(',', '.', (string) $r->input('berat_kg'))]);
        $d = $r->validate(['berat_kg' => ['required', 'numeric', 'min:20', 'max:300']], [
            'berat_kg.required' => 'Masukkan berat badanmu.',
            'berat_kg.numeric'  => 'Berat badan harus berupa angka, mis. 62,4.',
            'berat_kg.min'      => 'Berat badan minimal 20 kg.',
            'berat_kg.max'      => 'Berat badan maksimal 300 kg.',
        ]);
        $kg = round((float) $d['berat_kg'], 1);

        DB::table('weight_logs')->updateOrInsert(
            ['user_id' => Auth::id(), 'tanggal' => today()->toDateString()],
            ['berat_kg' => $kg]
        );

        return back()->with('ok', 'Berat hari ini tersimpan.');
    }
}