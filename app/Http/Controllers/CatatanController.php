<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CatatanController extends Controller
{
    private const SATUAN = ['porsi', 'piring', 'mangkuk', 'butir', 'potong', 'buah', 'gelas', 'bungkus', 'sendok makan'];

    /** Item milik pengguna yang sedang login (404 bila bukan miliknya). */
    private function itemMilik(int $id): object
    {
        $it = DB::table('meal_entry_items as i')
            ->join('meal_entries as e', 'e.id', '=', 'i.meal_entry_id')
            ->where('i.id', $id)->where('e.user_id', Auth::id())
            ->select('i.*', 'e.tanggal', 'e.id as entry_id')->first();
        abort_unless($it, 404);

        return $it;
    }

    public function ubahItem(Request $r, int $id)
    {
        $it = $this->itemMilik($id);
        $n  = (float) str_replace(',', '.', (string) $r->input('jumlah'));
        if ($n < 0.25 || $n > 50) {
            return back()->with('ok', 'Jumlah harus antara 0,25 dan 50.');
        }

        $f = $it->food_id ? DB::table('foods')->where('id', $it->food_id)->first() : null;
        if ($f) {
            // Hitung ulang dari data makanan
            $baru = [
                'berat_gram' => $f->berat_gram ? round($f->berat_gram * $n, 1) : null,
                'kalori'     => round($f->kalori * $n, 1),
                'protein_g'  => round($f->protein_g * $n, 1),
                'karbo_g'    => round($f->karbo_g * $n, 1),
                'lemak_g'    => round($f->lemak_g * $n, 1),
            ];
        } else {
            // Tanpa data makanan: skalakan nilai yang tersimpan
            $k = $n / (float) $it->jumlah;
            $baru = [
                'berat_gram' => $it->berat_gram ? round($it->berat_gram * $k, 1) : null,
                'kalori'     => round($it->kalori * $k, 1),
                'protein_g'  => round($it->protein_g * $k, 1),
                'karbo_g'    => round($it->karbo_g * $k, 1),
                'lemak_g'    => round($it->lemak_g * $k, 1),
            ];
        }
        DB::table('meal_entry_items')->where('id', $id)->update($baru + ['jumlah' => $n]);

        return redirect()->route('dashboard', ['tanggal' => $it->tanggal])->with('ok', 'Jumlah diperbarui.');
    }

    public function hapusItem(int $id)
    {
        $it = $this->itemMilik($id);

        DB::transaction(function () use ($it, $id) {
            DB::table('meal_entry_items')->where('id', $id)->delete();
            // Waktu makan yang sudah kosong ikut dihapus
            if (! DB::table('meal_entry_items')->where('meal_entry_id', $it->entry_id)->exists()) {
                DB::table('meal_entries')->where('id', $it->entry_id)->delete();
            }
        });

        return redirect()->route('dashboard', ['tanggal' => $it->tanggal])->with('ok', 'Item dihapus dari catatan.');
    }

    /** Tambah makanan buatan pengguna (hanya terlihat oleh pembuatnya). */
    public function makananBaru(Request $r)
    {
        foreach (['kalori', 'protein_g', 'karbo_g', 'lemak_g', 'berat_gram'] as $k) {
            if ($r->filled($k)) {
                $r->merge([$k => str_replace(',', '.', (string) $r->input($k))]);
            }
        }

        $d = $r->validate([
            'nama'       => ['required', 'string', 'max:160'],
            'satuan'     => ['required', Rule::in(self::SATUAN)],
            'kalori'     => ['required', 'numeric', 'between:0,3000'],
            'protein_g'  => ['nullable', 'numeric', 'between:0,500'],
            'karbo_g'    => ['nullable', 'numeric', 'between:0,500'],
            'lemak_g'    => ['nullable', 'numeric', 'between:0,500'],
            'berat_gram' => ['nullable', 'numeric', 'between:1,5000'],
            'waktu'      => ['nullable', Rule::in(array_keys(Gizi::WAKTU))],
            'tanggal'    => ['nullable', 'date'],
        ], [
            'nama.required'   => 'Nama makanan wajib diisi.',
            'satuan.required' => 'Pilih satuan porsi.',
            'kalori.required' => 'Kalori wajib diisi.',
            '*.numeric'       => 'Isi dengan angka, mis. 250 atau 12,5.',
            '*.between'       => 'Angka di luar rentang yang wajar.',
        ]);

        DB::table('foods')->insert([
            'nama' => trim($d['nama']), 'kategori' => 'lainnya', 'satuan' => $d['satuan'], 'jumlah_default' => 1,
            'berat_gram' => $d['berat_gram'] ?? null, 'kalori' => $d['kalori'],
            'protein_g' => $d['protein_g'] ?? 0, 'karbo_g' => $d['karbo_g'] ?? 0, 'lemak_g' => $d['lemak_g'] ?? 0,
            'sumber' => 'pengguna', 'created_by' => Auth::id(), 'is_verified' => 0,
        ]);

        return redirect()->route('meals.create', [
            'waktu' => $d['waktu'] ?? 'sarapan', 'tanggal' => $d['tanggal'] ?? today()->toDateString(), 'q' => trim($d['nama']),
        ])->with('ok', 'Makanan tersimpan. Pilih dari hasil pencarian untuk mencatatnya.');
    }
}