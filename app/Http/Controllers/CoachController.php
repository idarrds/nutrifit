<?php

namespace App\Http\Controllers;

use App\Support\Gizi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CoachController extends Controller
{
    public function index(Request $r)
    {
            if (Auth::user()->role === 'coach') {
            return redirect()->route('chat');
        }

        $uid      = Auth::id();
        $kategori = DB::table('coach_categories')->orderBy('id')->get();
        $r->validate(['kategori' => ['nullable', 'in:' . $kategori->pluck('kode')->implode(',')]]);
        $aktif = $r->query('kategori');

        $q = DB::table('coaches')->where('is_active', 1);
        if ($aktif) {
            $q->whereIn('id', DB::table('coach_category_map as m')
                ->join('coach_categories as c', 'c.id', '=', 'm.category_id')
                ->where('c.kode', $aktif)->select('m.coach_id'));
        }

        return view('coach.index', [
            'coaches'    => $q->orderByDesc('rating_rata')->get(),
            'kategori'   => $kategori,
            'aktif'      => $aktif,
            'premium'    => Gizi::langgananAktif($uid),
            'percakapan' => DB::table('conversations')->where('user_id', $uid)->pluck('id', 'coach_id'),
        ]);
    }

    public function mulaiChat(int $coach)
    {
        $uid = Auth::id();
        if (! Gizi::langgananAktif($uid)) {
            return redirect()->route('plans')->with('ok', 'Aktifkan paket Premium untuk mulai chat dengan coach.');
        }
        abort_unless(DB::table('coaches')->where('id', $coach)->where('is_active', 1)->exists(), 404);

        DB::table('conversations')->insertOrIgnore(['user_id' => $uid, 'coach_id' => $coach]);
        $id = DB::table('conversations')->where('user_id', $uid)->where('coach_id', $coach)->value('id');

        return redirect()->route('chat.show', $id);
    }
}