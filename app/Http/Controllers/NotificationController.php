<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index()
    {
        $daftar = DB::table('notifications')->where('user_id', Auth::id())->orderByDesc('id')->limit(50)->get();

        return view('notifications.index', compact('daftar'));
    }

    public function buka(int $id)
    {
        $n = DB::table('notifications')->where('id', $id)->where('user_id', Auth::id())->first();
        abort_unless($n, 404);

        DB::table('notifications')->where('id', $id)->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);

        // Hanya arahkan ke alamat di aplikasi ini
        $t = (string) $n->tautan;
        $aman = $t !== '' && (str_starts_with($t, url('/') . '/') || (str_starts_with($t, '/') && ! str_starts_with($t, '//')));

        return redirect($aman ? $t : route('notifications'));
    }

    public function bacaSemua()
    {
        DB::table('notifications')->where('user_id', Auth::id())->whereNull('dibaca_pada')->update(['dibaca_pada' => now()]);

        return back()->with('ok', 'Semua notifikasi ditandai sudah dibaca.');
    }
}