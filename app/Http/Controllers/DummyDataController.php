<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DummyDataController extends Controller
{
    // produk => [harga, modal satuan, rata-rata qty per hari, kanal]
    private const PRODUK = [
        'Kopi Susu'  => [18000, 9000, 20, ['Toko', 'Shopee']],
        'Roti Bakar' => [15000, 8000, 10, ['Toko', 'Shopee']],
        'Es Teh'     => [5000, 2000, 25, ['Toko']],
    ];

    public function store(Request $request)
    {
        abort_unless(app()->environment('local'), 404);

        $data = $request->validate([
            'mulai'   => 'nullable|date_format:Y-m-d',
            'selesai' => 'nullable|date_format:Y-m-d',
        ]);

        $mulai = Carbon::parse($data['mulai'] ?? today()->subDays(29))->startOfDay();
        $selesai = Carbon::parse($data['selesai'] ?? today())->startOfDay();

        abort_if($selesai->lt($mulai), 422, 'selesai harus setelah mulai');
        abort_if($mulai->diffInDays($selesai) > 365, 422, 'Maksimal 366 hari');

        $hasil = DB::transaction(function () use ($mulai, $selesai) {
            $sales = $this->sales($mulai, $selesai);
            $expenses = $this->expenses($mulai, $selesai);
            [$reports, $proposals] = $this->report($mulai, $selesai);

            return compact('sales', 'expenses', 'reports', 'proposals');
        });

        return response()->json(['ditambahkan' => $hasil], 201);
    }

    private function sales(Carbon $mulai, Carbon $selesai): int
    {
        $tengah = $mulai->copy()->addDays(intdiv($mulai->diffInDays($selesai) + 1, 2));
        $rows = [];

        for ($hari = $mulai->copy(); $hari->lte($selesai); $hari->addDay()) {
            foreach (self::PRODUK as $produk => [$harga, $modal, $dasar, $kanalList]) {
                $qtyDasar = $dasar;

                // Simulasi: harga Kopi Susu naik di paruh kedua, penjualan turun
                if ($produk === 'Kopi Susu' && $hari->gte($tengah)) {
                    $harga = 20000;
                    $qtyDasar = $dasar * 0.6;
                }

                foreach ($kanalList as $kanal) {
                    $porsi = $kanal === 'Shopee' ? 0.4 : 1;
                    $ramai = $hari->isWeekend() ? 1.3 : 1;
                    $qty = max(1, (int) round($qtyDasar * $porsi * $ramai * mt_rand(80, 120) / 100));

                    $rows[] = [
                        'tanggal'     => $hari->toDateString(),
                        'produk'      => $produk,
                        'kanal'       => $kanal,
                        'qty'         => $qty,
                        'omzet'       => $qty * $harga,
                        'total_modal' => $qty * $modal,
                    ];
                }
            }
        }

        // Baris yang sudah ada (tanggal+produk+kanal) tidak ditimpa
        $jumlah = 0;
        foreach (array_chunk($rows, 500) as $chunk) {
            $jumlah += DB::table('sales')->insertOrIgnore($chunk);
        }

        return $jumlah;
    }

    private function expenses(Carbon $mulai, Carbon $selesai): int
    {
        // Tanggal yang sudah punya pengeluaran dilewati
        $sudahAda = DB::table('expenses')
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->pluck('tanggal')
            ->flip();

        $rows = [];

        for ($hari = $mulai->copy(); $hari->lte($selesai); $hari->addDay()) {
            $tanggal = $hari->toDateString();
            if ($sudahAda->has($tanggal)) {
                continue;
            }

            $items = [['Operasional', 'Kemasan dan es batu', mt_rand(20, 60) * 1000]];

            if ($hari->day === 1)  $items[] = ['Sewa', 'Sewa tempat bulanan', 1500000];
            if ($hari->day === 5)  $items[] = ['Listrik', 'Tagihan listrik', mt_rand(300, 450) * 1000];
            if ($hari->day === 25) $items[] = ['Gaji', 'Gaji karyawan', 2000000];
            if ($hari->isMonday()) $items[] = ['Iklan', 'Iklan Shopee', mt_rand(50, 150) * 1000];

            foreach ($items as [$kategori, $keterangan, $jumlah]) {
                $rows[] = compact('tanggal', 'kategori', 'keterangan', 'jumlah');
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('expenses')->insert($chunk);
        }

        return count($rows);
    }

    private function report(Carbon $mulai, Carbon $selesai): array
    {
        $periode = [$mulai->toDateString(), $selesai->toDateString()];

        if (DB::table('reports')->where('mulai', $periode[0])->where('selesai', $periode[1])->exists()) {
            return [0, 0];
        }

        $sales = DB::table('sales')->whereBetween('tanggal', $periode)->orderBy('tanggal')->get();
        $omzet = (int) $sales->sum('omzet');
        $modal = (int) $sales->sum('total_modal');
        $biaya = (int) DB::table('expenses')->whereBetween('tanggal', $periode)->sum('jumlah');

        $perProduk = [];
        $usulan = [];
        $tengah = $mulai->copy()->addDays(intdiv($mulai->diffInDays($selesai) + 1, 2))->toDateString();

        foreach ($sales->groupBy('produk') as $produk => $baris) {
            [$awal, $akhir] = $baris->partition(function ($r) use ($tengah) {
                return $r->tanggal < $tengah;
            });

            // rata-rata qty per hari (semua kanal dijumlah)
            $qtyAwal = $awal->groupBy('tanggal')->map->sum('qty')->avg() ?: 0;
            $qtyAkhir = $akhir->groupBy('tanggal')->map->sum('qty')->avg() ?: 0;
            $tren = $qtyAwal ? round(($qtyAkhir - $qtyAwal) / $qtyAwal * 100, 1) : 0;

            $perProduk[] = [
                'produk' => $produk,
                'qty'    => (int) $baris->sum('qty'),
                'omzet'  => (int) $baris->sum('omzet'),
                'tren_persen' => $tren,
            ];

            if ($awal->isEmpty() || $akhir->isEmpty()) {
                continue;
            }

            $hargaAwal = intdiv($awal->last()->omzet, $awal->last()->qty);
            $hargaAkhir = intdiv($akhir->last()->omzet, $akhir->last()->qty);

            if ($tren < -10 && $hargaAkhir > $hargaAwal) {
                $usulan[] = [
                    'produk'     => $produk,
                    'harga_lama' => $hargaAkhir,
                    'harga_baru' => $hargaAwal,
                    'alasan'     => 'Qty harian turun ' . abs($tren) . '% setelah harga naik',
                ];
            }
        }

        $now = now();
        $reportId = DB::table('reports')->insertGetId([
            'mulai'   => $periode[0],
            'selesai' => $periode[1],
            'hasil'   => json_encode([
                'omzet'       => $omzet,
                'total_modal' => $modal,
                'biaya'       => $biaya,
                'laba_bersih' => $omzet - $modal - $biaya,
                'produk'      => $perProduk,
            ]),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($usulan as $u) {
            DB::table('proposals')->insert($u + [
                'report_id'  => $reportId,
                'status'     => 'menunggu',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return [1, count($usulan)];
    }
}