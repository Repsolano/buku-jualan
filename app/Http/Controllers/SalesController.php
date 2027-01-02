<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    public function index(Request $r)
    {
        $cari = trim((string) $r->query('cari'));
        $rows = DB::table('sales')
            ->when($cari !== '', fn($q) => $q->where('produk', 'like', "%$cari%"))
            ->orderByDesc('tanggal')->orderByDesc('id')->paginate(50)->withQueryString();
        $edit = $r->query('ubah') ? DB::table('sales')->find((int) $r->query('ubah')) : null;

        if ($r->wantsJson()) {
            return response()->json([
                'rows' => $rows->items(),
                'prev' => $rows->previousPageUrl(),
                'next' => $rows->nextPageUrl(),
            ]);
        }

        return view('sales', compact('cari', 'rows', 'edit'));
    }

    public function save(Request $r, ?int $id = null)
    {
        $d = $r->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'produk' => 'required|string|max:100',
            'kanal' => 'required|string|max:50',
            'qty' => 'required|integer|min:0|max:1000000',
            'harga' => 'required|integer|min:0|max:1000000000',
            'modal' => 'required|integer|min:0|max:1000000000',
        ]);
        $key = ['tanggal' => $d['tanggal'], 'produk' => $d['produk'], 'kanal' => $d['kanal']];
        if (DB::table('sales')->where($key)->when($id, fn($q) => $q->where('id', '!=', $id))->exists()) {
            return back()->withInput()->withErrors('Sudah ada data untuk tanggal, produk, dan kanal itu. Ubah baris yang ada.');
        }
        $row = $key + ['qty' => $d['qty'], 'omzet' => $d['qty'] * $d['harga'], 'total_modal' => $d['qty'] * $d['modal']];
        $id ? DB::table('sales')->where('id', $id)->update($row) : DB::table('sales')->insert($row);
        return redirect()->route('sales')->with('ok', 'Data penjualan tersimpan.');
    }

    public function delete(int $id)
    {
        DB::table('sales')->where('id', $id)->delete();
        return back()->with('ok', 'Data penjualan dihapus.');
    }
}
