<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    public function index()
    {
        return view('expenses', [
            'rows' => DB::table('expenses')->orderByDesc('tanggal')->orderByDesc('id')->paginate(50),
        ]);
    }

    public function store(Request $r)
    {
        DB::table('expenses')->insert($r->validate([
            'tanggal' => 'required|date_format:Y-m-d', 'kategori' => 'required|string|max:50',
            'keterangan' => 'nullable|string|max:150', 'jumlah' => 'required|integer|min:1|max:1000000000000',
        ]));
        return back()->with('ok', 'Pengeluaran tersimpan.');
    }

    public function delete(int $id)
    {
        DB::table('expenses')->where('id', $id)->delete();
        return back()->with('ok', 'Pengeluaran dihapus.');
    }
}
