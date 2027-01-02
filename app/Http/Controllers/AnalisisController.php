<?php

namespace App\Http\Controllers;

use App\Services\Analyzer;
use App\Services\Spreadsheet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AnalisisController extends Controller
{
    public function index(Request $r)
    {
        $reports = DB::table('reports')->latest('id')->get();
        $report = $r->query('laporan') ? $reports->firstWhere('id', (int) $r->query('laporan')) : $reports->first();

        $hasil = $report ? json_decode($report->hasil, true) : null;
        $proposals = $report ? DB::table('proposals')->where('report_id', $report->id)->get() : collect();
        $siapDiterapkan = DB::table('proposals')->where('status', 'disetujui')->count();

        $lalu = [];
        if ($report) {
            $mulai = Carbon::parse($report->mulai);
            $hari = (int) $mulai->diffInDays(Carbon::parse($report->selesai)) + 1;
            $lalu = DB::table('sales')
                ->whereBetween('tanggal', [$mulai->copy()->subDays($hari)->toDateString(), $mulai->copy()->subDay()->toDateString()])
                ->groupBy('produk')
                ->selectRaw('produk, SUM(qty) as qty, SUM(omzet) as omzet')
                ->get();
        }

        if ($r->wantsJson()) {
            return response()->json([
                'reports' => $reports->map(fn($item) => ['id' => $item->id, 'mulai' => $item->mulai, 'selesai' => $item->selesai]),
                'report' => $report ? ['mulai' => $report->mulai, 'selesai' => $report->selesai] : null,
                'hasil' => $hasil,
                'proposals' => $proposals,
                'siap' => $siapDiterapkan,
                'lalu' => $lalu,
            ]);
        }

        return view('dashboard', compact('reports', 'report', 'hasil', 'proposals', 'siapDiterapkan'));
    }

    public function import(Request $r, Spreadsheet $sheet)
    {
        $r->validate(['file' => 'required|file|extensions:csv,txt,xlsx|max:5120']);
        $file = $r->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        try {
            $data = $sheet->read($file->getRealPath(), $ext);
        } catch (RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        $head = array_map(fn($h) => strtolower(trim($h)), array_shift($data) ?? []);
        $wajib = ['tanggal', 'produk', 'kanal', 'qty', 'harga', 'modal'];
        if (array_diff($wajib, $head)) {
            return back()->withErrors('Kolom wajib: ' . implode(', ', $wajib));
        }

        $rows = [];
        foreach ($data as $i => $v) {
            if (!$v) continue;
            $v = array_pad($v, count($head), '');
            $d = count($v) === count($head) ? array_combine($head, $v) : [];
            // Excel menyimpan tanggal sebagai nomor seri
            if ($ext === 'xlsx' && is_numeric($d['tanggal'] ?? null)) {
                $d['tanggal'] = Carbon::create(1899, 12, 30)->addDays((int) $d['tanggal'])->toDateString();
            }
            $ok = validator($d, [
                'tanggal' => 'required|date_format:Y-m-d',
                'produk' => 'required|max:100',
                'kanal' => 'required|max:50',
                'qty' => 'required|integer|min:0',
                'harga' => 'required|integer|min:0',
                'modal' => 'required|integer|min:0',
            ]);
            if ($ok->fails()) return back()->withErrors('Baris ' . ($i + 2) . ' tidak valid. Tidak ada data yang disimpan.');

            $key = $d['tanggal'] . '|' . mb_strtolower($d['produk'] . '|' . $d['kanal']);
            $rows[$key] ??= ['tanggal' => $d['tanggal'], 'produk' => $d['produk'], 'kanal' => $d['kanal'], 'qty' => 0, 'omzet' => 0, 'total_modal' => 0];
            $rows[$key]['qty'] += $d['qty'];
            $rows[$key]['omzet'] += $d['qty'] * $d['harga'];
            $rows[$key]['total_modal'] += $d['qty'] * $d['modal'];
        }

        // upload ulang file yang sama tidak menggandakan data
        foreach (array_chunk(array_values($rows), 500) as $chunk) {
            DB::table('sales')->upsert($chunk, ['tanggal', 'produk', 'kanal'], ['qty', 'omzet', 'total_modal']);
        }
        return back()->with('ok', count($rows) . ' baris data tersimpan.');
    }

    public function analyze(Request $r, Analyzer $analyzer)
    {
        $p = $r->validate(['mulai' => 'required|date_format:Y-m-d', 'selesai' => 'required|date_format:Y-m-d|after_or_equal:mulai']);
        $hasil = $analyzer->run($p['mulai'], $p['selesai']);
        if (!$hasil['omzet'] && !$hasil['omzet_lalu'] && !$hasil['biaya']) {
            return back()->withErrors('Tidak ada data penjualan atau pengeluaran pada periode itu.');
        }

        $id = DB::transaction(function () use ($p, $hasil) {
            $id = DB::table('reports')->insertGetId($p + ['hasil' => json_encode($hasil), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('proposals')->where('status', 'menunggu')->update(['status' => 'kedaluwarsa', 'updated_at' => now()]);
            foreach ($hasil['produk'] as $row) {
                if (!$row['saran']) continue;
                DB::table('proposals')->insert([
                    'report_id' => $id,
                    'produk' => $row['produk'],
                    'harga_lama' => $row['saran']['lama'],
                    'harga_baru' => $row['saran']['baru'],
                    'alasan' => mb_substr($row['dugaan'], 0, 255),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            return $id;
        });
        return redirect()->route('home', ['laporan' => $id]);
    }

    public function decide(Request $r, int $id)
    {
        $status = $r->validate(['status' => 'required|in:disetujui,ditolak'])['status'];
        DB::table('proposals')->where('id', $id)->where('status', 'menunggu')
            ->update(['status' => $status, 'updated_at' => now()]);
        return back();
    }

    /** Daftar harga yang sudah disetujui, untuk dimasukkan ke toko online. */
    public function export()
    {
        $rows = DB::table('proposals')->where('status', 'disetujui')->orderBy('id')->get();
        // cegah nama produk dibaca sebagai rumus oleh Excel
        $aman = fn(string $s) => preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;

        return response()->streamDownload(function () use ($rows, $aman) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['produk', 'harga_lama', 'harga_baru', 'disetujui_pada'], ',', '"', '');
            foreach ($rows as $u) {
                fputcsv($f, [$aman($u->produk), $u->harga_lama, $u->harga_baru, $u->updated_at], ',', '"', '');
            }
            fclose($f);
        }, 'harga-disetujui.csv', ['Content-Type' => 'text/csv']);
    }

    public function applied(int $id)
    {
        // Nanti: kirim harga lewat API toko di sini, tandai hanya jika berhasil.
        DB::table('proposals')->where('id', $id)->where('status', 'disetujui')
            ->update(['status' => 'diterapkan', 'updated_at' => now()]);
        return back();
    }
}
