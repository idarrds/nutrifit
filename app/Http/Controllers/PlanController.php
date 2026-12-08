<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        $plans  = DB::table('plans')->where('is_active', 1)->orderBy('harga')->get();
        $fitur  = DB::table('plan_features')->whereIn('plan_id', $plans->pluck('id')->all())
            ->orderBy('urutan')->get()->groupBy('plan_id');
        $metode = DB::table('payment_methods')->where('is_active', 1)->orderBy('id')->get();

        $aktif = Gizi::langgananAktif(Auth::id());
        $langganan = $aktif
            ? DB::table('subscriptions as s')->join('plans as p', 'p.id', '=', 's.plan_id')
                ->where('s.id', $aktif->subscription_id)->select('s.*', 'p.nama as nama_paket')->first()
            : null;

        return view('plans.index', compact('plans', 'fitur', 'metode', 'aktif', 'langganan'));
    }

    public function checkout(Request $r)
    {
        $uid = Auth::id();
        $d = $r->validate([
            'paket'  => ['required', Rule::in(DB::table('plans')->where('is_active', 1)->pluck('kode')->all())],
            'metode' => ['required', Rule::in(DB::table('payment_methods')->where('is_active', 1)->pluck('kode')->all())],
            'bank'   => [Rule::requiredIf($r->input('metode') === 'transfer_bank'), 'nullable', Rule::in(['BCA', 'MANDIRI', 'BNI'])],
        ], [
            'paket.required'  => 'Pilih salah satu paket.',
            'paket.in'        => 'Paket yang dipilih tidak tersedia.',
            'metode.required' => 'Pilih metode pembayaran.',
            'metode.in'       => 'Metode pembayaran tidak tersedia.',
            'bank.required'   => 'Pilih bank untuk Virtual Account.',
            'bank.in'         => 'Bank yang dipilih tidak tersedia.',
        ]);

        if ($aktif = Gizi::langgananAktif($uid)) {
            return back()->withErrors(['paket' => 'Paket Premium kamu masih aktif sampai '
                . Carbon::parse($aktif->berakhir_pada)->locale('id')->isoFormat('D MMMM Y') . '.']);
        }

        // Harga selalu diambil dari database, bukan dari kiriman browser.
        $plan   = DB::table('plans')->where('kode', $d['paket'])->first();
        $metode = DB::table('payment_methods')->where('kode', $d['metode'])->first();
        $bank   = $d['metode'] === 'transfer_bank' ? $d['bank'] : null;

        $paymentId = DB::transaction(function () use ($uid, $plan, $metode, $bank) {
            // Tutup tagihan lama yang belum dibayar
            DB::table('payments')->where('user_id', $uid)->where('status', 'menunggu')->update(['status' => 'dibatalkan']);
            DB::table('subscriptions')->where('user_id', $uid)->where('status', 'menunggu_pembayaran')->update(['status' => 'dibatalkan']);

            $subId = DB::table('subscriptions')->insertGetId([
                'user_id' => $uid, 'plan_id' => $plan->id, 'status' => 'menunggu_pembayaran',
            ]);

            return DB::table('payments')->insertGetId([
                'user_id' => $uid, 'subscription_id' => $subId, 'method_id' => $metode->id,
                'jumlah' => $plan->harga, 'status' => 'menunggu',
                'kode_referensi' => 'NF-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'bank_kode' => $bank,
                'nomor_va' => $bank ? '8' . str_pad((string) random_int(0, 9999999999999), 13, '0', STR_PAD_LEFT) : null,
                'kedaluwarsa_pada' => now()->addDay(),
            ]);
        });

        return redirect()->route('payments.show', $paymentId);
    }

    public function bayar(int $id)
    {
        $p = $this->milik($id);

        // Tagihan yang lewat batas waktu ditandai kedaluwarsa
        if ($p->status === 'menunggu' && $p->kedaluwarsa_pada && Carbon::parse($p->kedaluwarsa_pada)->isPast()) {
            DB::table('payments')->where('id', $id)->update(['status' => 'kedaluwarsa']);
            DB::table('subscriptions')->where('id', $p->subscription_id)->update(['status' => 'dibatalkan']);
            $p = $this->milik($id);
        }

        return view('payments.show', ['p' => $p, 'ujiCoba' => app()->environment('local')]);
    }

    /** Tombol uji coba. Nanti diganti webhook payment gateway yang memanggil aktifkan() yang sama. */
    public function konfirmasi(int $id)
    {
        abort_unless(app()->environment('local'), 404);
        $p = $this->milik($id);

        if ($p->status === 'menunggu' && $p->kedaluwarsa_pada && Carbon::parse($p->kedaluwarsa_pada)->isFuture()) {
            $this->aktifkan($p);
        }

        return redirect()->route('payments.show', $id)->with('ok', 'Pembayaran berhasil. Paket Premium aktif.');
    }

    public function batal()
    {
        $aktif = Gizi::langgananAktif(Auth::id());
        abort_unless($aktif, 404);

        DB::table('subscriptions')->where('id', $aktif->subscription_id)
            ->update(['auto_perpanjang' => 0, 'dibatalkan_pada' => now()]);

        return back()->with('ok', 'Perpanjangan otomatis dihentikan. Paket tetap aktif sampai '
            . Carbon::parse($aktif->berakhir_pada)->locale('id')->isoFormat('D MMMM Y') . '.');
    }

    private function milik(int $id): object
    {
        $p = DB::table('payments as pay')
            ->join('payment_methods as m', 'm.id', '=', 'pay.method_id')
            ->join('subscriptions as s', 's.id', '=', 'pay.subscription_id')
            ->join('plans as pl', 'pl.id', '=', 's.plan_id')
            ->where('pay.id', $id)->where('pay.user_id', Auth::id())
            ->select('pay.*', 'm.kode as metode_kode', 'm.nama as metode_nama', 'pl.nama as paket_nama', 'pl.durasi_hari')
            ->first();
        abort_unless($p, 404);

        return $p;
    }

    private function aktifkan(object $p): void
    {
        DB::transaction(function () use ($p) {
            DB::table('payments')->where('id', $p->id)->update(['status' => 'berhasil', 'dibayar_pada' => now()]);
            DB::table('subscriptions')->where('id', $p->subscription_id)->update([
                'status' => 'aktif', 'mulai_pada' => now(), 'berakhir_pada' => now()->addDays((int) $p->durasi_hari),
            ]);
            DB::table('notifications')->insert([
                'user_id' => $p->user_id, 'tipe' => 'pembayaran', 'judul' => 'Pembayaran berhasil',
                'isi' => $p->paket_nama . ' aktif. Kamu sekarang bisa chat dengan coach.', 'tautan' => route('coach'),
            ]);
        });
    }
}