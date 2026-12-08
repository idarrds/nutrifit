<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PendampinganController extends Controller
{
    /** Halaman pengguna: rencana makan mingguan dan review coach. */
    public function rencana(Request $r)
    {
        $uid = Auth::id();
        if (! Gizi::langgananAktif($uid)) {
            return redirect()->route('plans')->with('ok', 'Rencana makan dan review mingguan tersedia untuk paket Premium.');
        }
        $r->validate(['minggu' => ['nullable', 'date']]);
        $minggu = Carbon::parse($r->query('minggu', today()->toDateString()))->startOfWeek(Carbon::MONDAY);

        $plan = DB::table('meal_plans as p')->join('coaches as c', 'c.id', '=', 'p.coach_id')
            ->where('p.user_id', $uid)->where('p.minggu_mulai', $minggu->toDateString())
            ->select('p.*', 'c.nama_tampilan')->first();

        $reviews = DB::table('weekly_reviews as w')->join('coaches as c', 'c.id', '=', 'w.coach_id')
            ->where('w.user_id', $uid)->orderByDesc('w.minggu_mulai')->limit(4)
            ->select('w.*', 'c.nama_tampilan')->get();

        return view('plan.mine', ['minggu' => $minggu, 'plan' => $plan, 'menu' => $this->menu($plan), 'reviews' => $reviews]);
    }

    /** Halaman coach: susun rencana dan tulis review untuk satu pengguna. */
    public function form(Request $r, int $id)
    {
        $c = $this->muatCoach($id);
        $r->validate(['minggu' => ['nullable', 'date']]);
        $minggu = Carbon::parse($r->query('minggu', today()->toDateString()))->startOfWeek(Carbon::MONDAY);
        $akhir  = $minggu->copy()->addDays(6);

        $plan = DB::table('meal_plans')->where('user_id', $c->user_id)->where('minggu_mulai', $minggu->toDateString())->first();
        $review = DB::table('weekly_reviews')->where('user_id', $c->user_id)->where('coach_id', $c->coach_id)
            ->where('minggu_mulai', $minggu->toDateString())->first();

        // Ringkasan catatan makan pengguna, hanya jika ia membagikannya
        $ringkas = null;
        if ($c->bagikan_catatan) {
            $hari = DB::table('v_daily_nutrition')->where('user_id', $c->user_id)
                ->whereBetween('tanggal', [$minggu->toDateString(), $akhir->toDateString()])->get();
            $ringkas = [
                'hari'    => $hari->count(),
                'kalori'  => $hari->isEmpty() ? 0 : $hari->avg('total_kalori'),
                'protein' => $hari->isEmpty() ? 0 : $hari->avg('total_protein_g'),
                'goal'    => Gizi::goalFor($c->user_id, $minggu->toDateString()),
            ];
        }

        return view('plan.form', ['c' => $c, 'minggu' => $minggu, 'akhir' => $akhir, 'plan' => $plan,
            'menu' => $this->menu($plan), 'review' => $review, 'ringkas' => $ringkas]);
    }

    public function simpanRencana(Request $r, int $id)
    {
        $c = $this->muatCoach($id);
        $d = $r->validate([
            'minggu'    => ['required', 'date'],
            'judul'     => ['required', 'string', 'max:160'],
            'catatan'   => ['nullable', 'string', 'max:500'],
            'menu'      => ['nullable', 'array'],
            'menu.*.*'  => ['nullable', 'string', 'max:300'],
        ], [
            'judul.required'  => 'Judul rencana wajib diisi, mis. "Minggu 2 - Defisit Lembut".',
            'menu.*.*.max'    => 'Satu isian menu terlalu panjang. Maksimal 300 karakter.',
        ]);
        $minggu = Carbon::parse($d['minggu'])->startOfWeek(Carbon::MONDAY)->toDateString();

        DB::transaction(function () use ($c, $d, $minggu) {
            $plan = DB::table('meal_plans')->where('user_id', $c->user_id)->where('minggu_mulai', $minggu)->first();
            $data = ['coach_id' => $c->coach_id, 'judul' => $d['judul'], 'catatan' => $d['catatan'] ?? null];

            if ($plan) {
                $planId = $plan->id;
                DB::table('meal_plans')->where('id', $planId)->update($data);
                DB::table('meal_plan_items')->where('meal_plan_id', $planId)->delete();
            } else {
                $planId = DB::table('meal_plans')->insertGetId($data + ['user_id' => $c->user_id, 'minggu_mulai' => $minggu]);
            }

            foreach (array_keys(Gizi::HARI) as $h) {
                foreach (array_keys(Gizi::WAKTU) as $w) {
                    $teks = trim((string) ($d['menu'][$h][$w] ?? ''));
                    if ($teks !== '') {
                        DB::table('meal_plan_items')->insert([
                            'meal_plan_id' => $planId, 'hari' => $h, 'waktu_makan' => $w, 'deskripsi' => $teks,
                        ]);
                    }
                }
            }
        });

        Gizi::beriTahu($c->user_id, 'sistem', 'Rencana makan baru dari ' . $c->nama_tampilan, $d['judul'],
            route('plan.mine', ['minggu' => $minggu]));

        return redirect()->route('coach.pendampingan', ['id' => $id, 'minggu' => $minggu])->with('ok', 'Rencana makan tersimpan.');
    }

    public function simpanReview(Request $r, int $id)
    {
        $c = $this->muatCoach($id);
        $d = $r->validate([
            'minggu'    => ['required', 'date'],
            'ringkasan' => ['required', 'string', 'max:3000'],
        ], [
            'ringkasan.required' => 'Tulis isi review dulu sebelum mengirim.',
            'ringkasan.max'      => 'Review terlalu panjang. Maksimal 3.000 karakter.',
        ]);
        $minggu = Carbon::parse($d['minggu'])->startOfWeek(Carbon::MONDAY)->toDateString();

        DB::table('weekly_reviews')->updateOrInsert(
            ['user_id' => $c->user_id, 'coach_id' => $c->coach_id, 'minggu_mulai' => $minggu],
            ['ringkasan' => $d['ringkasan']]
        );

        Gizi::beriTahu($c->user_id, 'sistem', 'Review mingguan dari ' . $c->nama_tampilan, null,
            route('plan.mine', ['minggu' => $minggu]));

        return redirect()->route('coach.pendampingan', ['id' => $id, 'minggu' => $minggu])->with('ok', 'Review terkirim.');
    }

    /** Percakapan milik coach yang sedang login (404 bila bukan). */
    private function muatCoach(int $id): object
    {
        $c = DB::table('conversations as cv')
            ->join('coaches as co', 'co.id', '=', 'cv.coach_id')
            ->join('users as u', 'u.id', '=', 'cv.user_id')
            ->where('cv.id', $id)->where('co.user_id', Auth::id())
            ->select('cv.*', 'co.nama_tampilan', 'u.nama_lengkap as nama_pengguna')->first();
        abort_unless($c, 404);

        return $c;
    }

    /** Susun item rencana menjadi [hari][waktu] => teks. */
    private function menu(?object $plan): array
    {
        $menu = [];
        if ($plan) {
            foreach (DB::table('meal_plan_items')->where('meal_plan_id', $plan->id)->get() as $it) {
                $menu[$it->hari][$it->waktu_makan] = $it->deskripsi;
            }
        }

        return $menu;
    }
}