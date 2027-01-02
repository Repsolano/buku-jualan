<?php
namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class Analyzer
{
    /** Bandingkan periode terpilih dengan periode sebelumnya yang sama panjang. */
    public function run(string $mulai, string $selesai): array
    {
        $a = Carbon::parse($mulai);
        $hari = (int) $a->diffInDays(Carbon::parse($selesai)) + 1;
        $pMulai = $a->copy()->subDays($hari)->toDateString();
        $pSelesai = $a->copy()->subDay()->toDateString();

        $kini = $this->ringkas($mulai, $selesai);
        $lalu = $this->ringkas($pMulai, $pSelesai);
        $produk = [];

        foreach ($kini->keys()->merge($lalu->keys())->unique() as $nama) {
            $k = $kini->get($nama);
            $l = $lalu->get($nama);
            $q1 = (int) ($k->qty ?? 0);
            $q0 = (int) ($l->qty ?? 0);
            $o1 = (int) ($k->omzet ?? 0);
            $o0 = (int) ($l->omzet ?? 0);
            $h1 = $q1 ? $o1 / $q1 : 0;
            $h0 = $q0 ? $o0 / $q0 : 0;
            $modal = $q1 ? $k->modal / $q1 : 0;

            $row = [
                'produk' => $nama, 'qty' => $q1, 'qty_lalu' => $q0,
                'omzet' => $o1, 'omzet_lalu' => $o0,
                'margin' => $o1 ? round(($o1 - $k->modal) / $o1 * 100, 1) : null,
                'dugaan' => 'Relatif stabil.', 'saran' => null,
            ];

            if (!$q0) {
                $row['dugaan'] = 'Belum ada data pembanding.';
            } elseif (!$q1) {
                $row['dugaan'] = 'Tidak terjual. Cek stok atau apakah produk dihentikan.';
            } else {
                $efekQty = ($q1 - $q0) * $h0;
                $efekHarga = ($h1 - $h0) * $q1;
                $turunQty = $q1 < $q0 * 0.9;

                if ($turunQty && $h1 > $h0 * 1.03) {
                    $row['dugaan'] = 'Jumlah terjual turun setelah harga rata-rata naik.';
                    $row['saran'] = $this->saran($h1, $h0, $modal);
                } elseif ($turunQty) {
                    $row['dugaan'] = 'Permintaan turun tanpa kenaikan harga berarti. Cek promo, stok, dan musim.';
                    $row['saran'] = $this->saran($h1, $h1 * 0.95, $modal);
                } elseif ($q1 > $q0 * 1.2) {
                    $row['dugaan'] = $h1 < $h0 * 0.97 ? 'Naik, bersamaan dengan harga lebih murah.' : 'Permintaan menguat.';
                    if ($h1 >= $h0 * 0.97) $row['saran'] = $this->saran($h1, $h1 * 1.03, $modal);
                }
                $row['dugaan'] .= ' Efek jumlah ' . $this->rp($efekQty) . ', efek harga ' . $this->rp($efekHarga) . '.';
            }
            $produk[] = $row;
        }

        // yang paling merugikan omzet tampil paling atas
        usort($produk, fn ($x, $y) => ($x['omzet'] - $x['omzet_lalu']) <=> ($y['omzet'] - $y['omzet_lalu']));

        $omzet = array_sum(array_column($produk, 'omzet'));
        $omzetLalu = array_sum(array_column($produk, 'omzet_lalu'));

        // pembukuan: laba kotor = omzet - modal, laba bersih = laba kotor - pengeluaran
        $rincian = $this->biaya($mulai, $selesai);
        $biaya = (int) array_sum($rincian);
        $biayaLalu = (int) array_sum($this->biaya($pMulai, $pSelesai));
        $kotor = $omzet - (int) $kini->sum('modal');
        $kotorLalu = $omzetLalu - (int) $lalu->sum('modal');

        $hasil = [
            'pembanding' => [$pMulai, $pSelesai],
            'omzet' => $omzet,
            'omzet_lalu' => $omzetLalu,
            'laba_kotor' => $kotor, 'laba_kotor_lalu' => $kotorLalu,
            'biaya' => $biaya, 'biaya_lalu' => $biayaLalu, 'rincian_biaya' => $rincian,
            'laba_bersih' => $kotor - $biaya, 'laba_bersih_lalu' => $kotorLalu - $biayaLalu,
            'kanal' => $this->kanal($mulai, $selesai, $pMulai, $pSelesai),
            'tren' => $this->tren($mulai, $selesai, $hari),
            'produk' => $produk,
        ];
        $hasil['ringkasan'] = $this->ringkasan($hasil);

        return $hasil;
    }

    private function biaya(string $a, string $b): array
    {
        return DB::table('expenses')->whereBetween('tanggal', [$a, $b])
            ->selectRaw('kategori, SUM(jumlah) jumlah')->groupBy('kategori')->orderByDesc('jumlah')
            ->pluck('jumlah', 'kategori')->map(fn ($n) => (int) $n)->all();
    }

    private function kanal(string $a, string $b, string $pa, string $pb): array
    {
        $per = fn ($x, $y) => DB::table('sales')->whereBetween('tanggal', [$x, $y])
            ->selectRaw('kanal, SUM(omzet) omzet')->groupBy('kanal')->pluck('omzet', 'kanal');
        $kini = $per($a, $b);
        $lalu = $per($pa, $pb);

        return $kini->keys()->merge($lalu->keys())->unique()
            ->map(fn ($k) => ['kanal' => $k, 'omzet' => (int) ($kini[$k] ?? 0), 'omzet_lalu' => (int) ($lalu[$k] ?? 0)])
            ->sortBy(fn ($r) => $r['omzet'] - $r['omzet_lalu'])->values()->all();
    }

    /** Omzet per potongan waktu, paling banyak 31 batang. */
    private function tren(string $a, string $b, int $hari): array
    {
        $lebar = (int) ceil($hari / 31);
        $awal = Carbon::parse($a);
        $ember = [];
        for ($i = 0; $i < $hari; $i += $lebar) {
            $ember[] = ['tanggal' => $awal->copy()->addDays($i)->toDateString(), 'omzet' => 0];
        }
        $harian = DB::table('sales')->whereBetween('tanggal', [$a, $b])
            ->selectRaw('tanggal, SUM(omzet) omzet')->groupBy('tanggal')->get();
        foreach ($harian as $h) {
            $ember[intdiv((int) $awal->diffInDays(Carbon::parse($h->tanggal)), $lebar)]['omzet'] += (int) $h->omzet;
        }
        return ['lebar' => $lebar, 'data' => $ember];
    }

    private function ringkasan(array $h): array
    {
        $out = [];
        if ($h['omzet_lalu']) {
            $persen = round(($h['omzet'] - $h['omzet_lalu']) / $h['omzet_lalu'] * 100, 1);
            $out[] = 'Omzet ' . ($persen < 0 ? 'turun ' : 'naik ') . str_replace('.', ',', (string) abs($persen)) . '% dibanding periode sebelumnya.';
        } else {
            $out[] = 'Belum ada omzet periode sebelumnya untuk dibandingkan.';
        }
        $p = $h['produk'][0] ?? null;
        if ($p && $p['omzet'] < $p['omzet_lalu']) {
            $out[] = "Produk paling lemah: {$p['produk']} (" . $this->rp($p['omzet'] - $p['omzet_lalu']) . ').';
        }
        $k = $h['kanal'][0] ?? null;
        if ($k && $k['omzet'] < $k['omzet_lalu']) {
            $out[] = "Kanal paling lemah: {$k['kanal']} (" . $this->rp($k['omzet'] - $k['omzet_lalu']) . ').';
        }
        if (!$h['biaya']) {
            $out[] = 'Belum ada pengeluaran dicatat, jadi laba bersih sama dengan laba kotor.';
        } elseif ($h['laba_bersih'] < 0) {
            $out[] = 'Rugi: pengeluaran lebih besar daripada laba kotor.';
        }
        return $out;
    }

    private function ringkas(string $a, string $b)
    {
        return DB::table('sales')->whereBetween('tanggal', [$a, $b])
            ->selectRaw('produk, SUM(qty) qty, SUM(omzet) omzet, SUM(total_modal) modal')
            ->groupBy('produk')->get()->keyBy('produk');
    }

    /** Harga saran tidak pernah di bawah modal + 10%. */
    private function saran(float $lama, float $target, float $modal): ?array
    {
        $baru = (int) (ceil(max($target, $modal * 1.1) / 100) * 100);
        $lama = (int) round($lama);
        return abs($baru - $lama) >= 100 ? ['lama' => $lama, 'baru' => $baru] : null;
    }

    private function rp(float $n): string
    {
        return ($n < 0 ? '-' : '+') . 'Rp' . number_format(abs($n), 0, ',', '.');
    }
}