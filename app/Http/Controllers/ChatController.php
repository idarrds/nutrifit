<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /** Ambil percakapan dan tentukan peran pemakai (pengguna atau coach). */
    private function muat(int $id): array
    {
        $uid = Auth::id();
        $c = DB::table('conversations as cv')
            ->join('coaches as co', 'co.id', '=', 'cv.coach_id')
            ->join('users as u', 'u.id', '=', 'cv.user_id')
            ->where('cv.id', $id)
            ->select('cv.*', 'co.user_id as coach_user_id', 'co.nama_tampilan', 'co.spesialisasi',
                     'co.is_online', 'u.nama_lengkap as nama_pengguna')
            ->first();
        abort_unless($c, 404);

        $sebagaiCoach = (int) $c->coach_user_id === (int) $uid;
        abort_unless($sebagaiCoach || (int) $c->user_id === (int) $uid, 404);

        return [$c, $sebagaiCoach];
    }

    private function kunci()
    {
        return redirect()->route('plans')
            ->with('ok', 'Paket Premium kamu belum aktif. Pilih paket untuk membuka chat dengan coach.');
    }

    /** Daftar percakapan di panel kiri. */
    private function daftar(int $uid, bool $sebagaiCoach)
    {
        return DB::table('conversations as cv')
            ->join('coaches as co', 'co.id', '=', 'cv.coach_id')
            ->join('users as u', 'u.id', '=', 'cv.user_id')
            ->where($sebagaiCoach ? 'co.user_id' : 'cv.user_id', $uid)
            ->orderByDesc('cv.last_message_at')
            ->select('cv.id', 'cv.last_message_at')
            ->selectRaw($sebagaiCoach ? 'u.nama_lengkap as nama' : 'co.nama_tampilan as nama')
            ->selectSub(fn ($q) => $q->from('messages as m')->select('m.isi')
                ->whereColumn('m.conversation_id', 'cv.id')->orderByDesc('m.id')->limit(1), 'pesan_terakhir')
            ->selectSub(fn ($q) => $q->from('messages as m')->select('m.tipe')
                ->whereColumn('m.conversation_id', 'cv.id')->orderByDesc('m.id')->limit(1), 'tipe_terakhir')
            ->get();
    }

    public function index()
    {
        $uid = Auth::id();
        $sebagaiCoach = Auth::user()->role === 'coach';
        if (! $sebagaiCoach && ! Gizi::langgananAktif($uid)) {
            return $this->kunci();
        }
        $pertama = $this->daftar($uid, $sebagaiCoach)->first();

        return $pertama
            ? redirect()->route('chat.show', $pertama->id)
            : redirect()->route($sebagaiCoach ? 'dashboard' : 'coach')->with('ok', 'Belum ada percakapan.');    }

    public function show(Request $r, int $id)
    {
        [$c, $sebagaiCoach] = $this->muat($id);
        $uid = Auth::id();
        if (! $sebagaiCoach && ! Gizi::langgananAktif($uid)) {
            return $this->kunci();
        }
        $r->validate(['tanggal' => ['nullable', 'date']]);

        // Tandai pesan lawan bicara sudah dibaca
        DB::table('messages')->where('conversation_id', $id)->where('pengirim_id', '!=', $uid)
            ->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);

        $pesan  = DB::table('messages')->where('conversation_id', $id)->orderBy('id')->get();
        $daftar = $this->daftar($uid, $sebagaiCoach);

        // Panel "Dibagikan dengan Coach"
        $tanggal = Carbon::parse($r->query('tanggal', today()->toDateString()))->toDateString();
        $panel = null;
        if ($c->bagikan_catatan) {
            $entries = DB::table('meal_entries')->where('user_id', $c->user_id)->where('tanggal', $tanggal)
                ->get()->keyBy('waktu_makan');
            $panel = [
                'goal'    => Gizi::goalFor($c->user_id, $tanggal),
                'sum'     => DB::table('v_daily_nutrition')->where('user_id', $c->user_id)->where('tanggal', $tanggal)->first(),
                'entries' => $entries,
                'items'   => DB::table('meal_entry_items')->whereIn('meal_entry_id', $entries->pluck('id')->all())
                                ->get()->groupBy('meal_entry_id'),
            ];
        }

        $call = DB::table('consultation_sessions')->where('user_id', $c->user_id)->where('coach_id', $c->coach_id)
            ->where('status', 'dijadwalkan')->where('jadwal_mulai', '>=', now())->orderBy('jadwal_mulai')->first();

        $lawan = $sebagaiCoach ? $c->nama_pengguna : $c->nama_tampilan;

        return view('chat.show', compact('c', 'sebagaiCoach', 'pesan', 'daftar', 'panel', 'tanggal', 'call', 'lawan'));
    }

    public function kirim(Request $r, int $id)
    {
        [$c, $sebagaiCoach] = $this->muat($id);
        if (! $sebagaiCoach && ! Gizi::langgananAktif(Auth::id())) {
            return $this->kunci();
        }
        $d = $r->validate(['isi' => ['required', 'string', 'max:2000']], [
            'isi.required' => 'Tulis pesan dulu sebelum mengirim.',
            'isi.max'      => 'Pesan terlalu panjang. Maksimal 2.000 karakter.',
        ]);

        DB::transaction(function () use ($id, $d) {
            DB::table('messages')->insert([
                'conversation_id' => $id, 'pengirim_id' => Auth::id(), 'tipe' => 'teks', 'isi' => $d['isi'],
            ]);
            DB::table('conversations')->where('id', $id)->update(['last_message_at' => now()]);
        });
        $penerima = $sebagaiCoach ? $c->user_id : $c->coach_user_id;
        $pengirim = $sebagaiCoach ? $c->nama_tampilan : Auth::user()->nama_lengkap;
        Gizi::beriTahu($penerima, 'pesan', 'Pesan baru dari ' . $pengirim,
            \Illuminate\Support\Str::limit($d['isi'], 80), route('chat.show', $id));
        return redirect()->route('chat.show', $id);
    }

    /** Dipanggil berkala oleh halaman chat untuk memeriksa pesan baru. */
    public function baru(Request $r, int $id)
    {
        $this->muat($id);
        $n = DB::table('messages')->where('conversation_id', $id)->where('pengirim_id', '!=', Auth::id())
            ->where('id', '>', (int) $r->query('setelah', 0))->count();

        return response()->json(['baru' => $n]);
    }

    public function bagikan(Request $r, int $id)
    {
        [, $sebagaiCoach] = $this->muat($id);
        abort_if($sebagaiCoach, 403);
        DB::table('conversations')->where('id', $id)->update(['bagikan_catatan' => $r->boolean('bagikan') ? 1 : 0]);

        return back()->with('ok', $r->boolean('bagikan') ? 'Catatan makan dibagikan ke coach.' : 'Catatan makan tidak lagi dibagikan.');
    }

    public function jadwalCall(Request $r, int $id)
    {
        [$c, $sebagaiCoach] = $this->muat($id);
        abort_if($sebagaiCoach, 403);
        $sub = Gizi::langgananAktif(Auth::id());
        if (! $sub) {
            return $this->kunci();
        }

        $d = $r->validate(['jadwal' => ['required', 'date', 'after:now']], [
            'jadwal.required' => 'Pilih tanggal dan jam call.',
            'jadwal.date'     => 'Format tanggal dan jam belum benar.',
            'jadwal.after'    => 'Pilih waktu di masa depan.',
        ]);
        $waktu = Carbon::parse($d['jadwal']);

        $terpakai = DB::table('consultation_sessions')->where('user_id', Auth::id())
            ->where('subscription_id', $sub->subscription_id)
            ->whereIn('status', ['dijadwalkan', 'selesai'])
            ->whereBetween('jadwal_mulai', [$waktu->copy()->startOfMonth(), $waktu->copy()->endOfMonth()])
            ->count();
        if ($terpakai >= 2) {
            return back()->withErrors(['jadwal' => 'Kuota 2 sesi video call di bulan itu sudah terpakai. Coba pilih bulan lain.']);
        }

        DB::table('consultation_sessions')->insert([
            'user_id' => Auth::id(), 'coach_id' => $c->coach_id, 'subscription_id' => $sub->subscription_id,
            'jadwal_mulai' => $waktu, 'durasi_menit' => 30,
        ]);

        return back()->with('ok', 'Jadwal call tersimpan: ' . $waktu->locale('id')->isoFormat('dddd, D MMMM [pukul] HH.mm') . ' WIB.');
    }
}