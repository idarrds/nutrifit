<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MealController extends Controller
{
    private const KOLOM = ['id', 'nama', 'satuan', 'jumlah_default', 'berat_gram', 'kalori', 'protein_g', 'karbo_g', 'lemak_g'];

    public function create(Request $r)
    {
        $r->validate([
            'waktu'   => ['nullable', Rule::in(array_keys(Gizi::WAKTU))],
            'tanggal' => ['nullable', 'date'],
        ]);
        $waktu   = $r->query('waktu', 'sarapan');
        $tanggal = $r->query('tanggal', today()->toDateString());

        // "Sering Dicatat Minggu Ini"; bila belum ada riwayat, tampilkan beberapa makanan umum
        $ids = DB::table('v_frequent_foods_7d')->where('user_id', Auth::id())
            ->orderByDesc('kali_dicatat')->limit(4)->pluck('food_id')->all();
        $frequent = $ids
            ? DB::table('foods')->whereIn('id', $ids)->get(self::KOLOM)
            : DB::table('foods')->whereIn('id', [9, 5, 10, 11])->get(self::KOLOM);

        return view('meals.create', [
            'waktu' => $waktu, 'tanggal' => $tanggal, 'frequent' => $frequent, 'q' => (string) $r->query('q', ''),
        ]);
    }

    public function search(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';

        return response()->json(
            DB::table('foods')->where('nama', 'like', $like)
                ->where(fn ($q) => $q->where('is_verified', 1)->orWhere('created_by', Auth::id()))
                ->orderBy('nama')->limit(8)->get(self::KOLOM)        );
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'tanggal'           => ['required', 'date'],
            'waktu_makan'       => ['required', Rule::in(array_keys(Gizi::WAKTU))],
            'items'             => ['required', 'array', 'min:1', 'max:30'],
            'items.*.food_id'   => ['required', 'integer', 'exists:foods,id'],
            'items.*.jumlah'    => ['required', 'numeric', 'min:0.25', 'max:50'],
        ], [
            'items.required' => 'Pilih minimal satu makanan sebelum menyimpan.',
            'items.min'      => 'Pilih minimal satu makanan sebelum menyimpan.',
        ]);

        $uid   = Auth::id();
        $foods = DB::table('foods')->whereIn('id', collect($d['items'])->pluck('food_id'))->get()->keyBy('id');

        DB::transaction(function () use ($d, $uid, $foods) {
            $entry = DB::table('meal_entries')->where('user_id', $uid)
                ->where('tanggal', $d['tanggal'])->where('waktu_makan', $d['waktu_makan'])->first();

            if ($entry) {
                $entryId = $entry->id;
                DB::table('meal_entries')->where('id', $entryId)->update(['status' => 'tercatat']);
            } else {
                $entryId = DB::table('meal_entries')->insertGetId([
                    'user_id' => $uid, 'tanggal' => $d['tanggal'], 'waktu_makan' => $d['waktu_makan'],
                    'jam' => now()->format('H:i:s'), 'status' => 'tercatat', 'metode_input' => 'manual',
                ]);
            }

            // Nilai gizi dihitung ulang di server dari data makanan, bukan dari input browser.
            foreach ($d['items'] as $it) {
                $f = $foods[$it['food_id']];
                $n = (float) $it['jumlah'];
                DB::table('meal_entry_items')->insert([
                    'meal_entry_id' => $entryId, 'food_id' => $f->id,
                    'nama_item'  => $f->nama, 'jumlah' => $n, 'satuan' => $f->satuan,
                    'berat_gram' => $f->berat_gram ? round($f->berat_gram * $n, 1) : null,
                    'kalori'     => round($f->kalori * $n, 1),
                    'protein_g'  => round($f->protein_g * $n, 1),
                    'karbo_g'    => round($f->karbo_g * $n, 1),
                    'lemak_g'    => round($f->lemak_g * $n, 1),
                    'sumber'     => 'manual',
                ]);
            }
        });

        Gizi::touchStreak($uid, $d['tanggal']);

        return redirect()->route('dashboard', ['tanggal' => $d['tanggal']])
            ->with('ok', 'Tersimpan ke ' . Gizi::WAKTU[$d['waktu_makan']] . '.');
    }
}