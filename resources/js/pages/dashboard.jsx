import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DataTable, Field, Form, Panel, rp } from '@/components/kit';

const turun = (kurang, teks) => <span className={kurang ? 'text-destructive' : ''}>{teks}</span>;

function Chart({ tren }) {
    const data = tren.data;
    const max = Math.max(1, ...data.map((d) => d.omzet));
    const w = 900 / data.length;
    return (
        <div>
            <h3 className="mb-2 font-medium">Tren omzet {tren.lebar > 1 ? `(per ${tren.lebar} hari)` : 'harian'}</h3>
            <p className="text-xs text-muted-foreground">Tertinggi {rp(max)}</p>
            <svg viewBox="0 0 900 150" className="w-full fill-primary" role="img" aria-label="Grafik tren omzet">
                {data.map((d, i) => (
                    <rect key={d.tanggal} x={i * w + 1} y={150 - (d.omzet / max) * 140} width={Math.max(1, w - 4)} height={(d.omzet / max) * 140} rx="4">
                        <title>{`${d.tanggal}: ${rp(d.omzet)}`}</title>
                    </rect>
                ))}
            </svg>
            <div className="flex justify-between text-xs text-muted-foreground">
                <span>{data[0].tanggal}</span><span>{data[data.length - 1].tanggal}</span>
            </div>
        </div>
    );
}

function Report({ report, hasil }) {
    const lengkap = hasil.laba_bersih !== undefined;
    return (
        <Panel title={`Laporan ${report.mulai} s.d. ${report.selesai}`}>
            <Button variant="outline" size="sm" className="print:hidden" onClick={() => window.print()}>Cetak / simpan PDF</Button>
            <p className="text-sm text-muted-foreground">Pembanding: {hasil.pembanding[0]} s.d. {hasil.pembanding[1]}.</p>
            {lengkap ? (
                <>
                    <ul className="list-disc pl-5 text-sm">{hasil.ringkasan.map((k) => <li key={k}>{k}</li>)}</ul>
                    <DataTable
                        head={['Pembukuan', 'Periode ini', 'Sebelumnya']}
                        rows={[['Omzet', 'omzet'], ['Laba kotor (omzet - modal)', 'laba_kotor'], ['Pengeluaran', 'biaya'], ['Laba bersih', 'laba_bersih']]
                            .map(([label, k]) => [label, turun(hasil[k] < 0, rp(hasil[k])), rp(hasil[k + '_lalu'])])}
                    />
                    {Object.keys(hasil.rincian_biaya).length > 0 && (
                        <div className="flex flex-wrap gap-2">
                            {Object.entries(hasil.rincian_biaya).map(([k, n]) => <Badge key={k} variant="secondary">{k}: {rp(n)}</Badge>)}
                        </div>
                    )}
                    <Chart tren={hasil.tren} />
                    <DataTable
                        head={['Kanal', 'Omzet', 'Sebelumnya', 'Selisih']}
                        rows={hasil.kanal.map((k) => [k.kanal, rp(k.omzet), rp(k.omzet_lalu), turun(k.omzet < k.omzet_lalu, rp(k.omzet - k.omzet_lalu))])}
                    />
                </>
            ) : (
                <p>Omzet {rp(hasil.omzet)}. Buat laporan baru agar laba, tren, dan kanal muncul.</p>
            )}
            <DataTable
                head={['Produk', 'Terjual (lalu)', 'Omzet', 'Margin', 'Dugaan penyebab']}
                rows={hasil.produk.map((p) => [p.produk, `${p.qty} (${p.qty_lalu})`, turun(p.omzet < p.omzet_lalu, rp(p.omzet)), p.margin === null ? '-' : `${p.margin}%`, p.dugaan])}
            />
        </Panel>
    );
}

export default function Dashboard({ base, csrf, data }) {
    const { reports, report, hasil, proposals, siap } = data;
    return (
        <>
            <Panel title="Data dan laporan" className="print:hidden">
                <Form action={`${base}/import`} csrf={csrf} encType="multipart/form-data">
                    <Field label="Data penjualan (CSV atau Excel)" type="file" name="file" accept=".csv,.xlsx" required />
                    <Button>Unggah data</Button>
                </Form>
                <Form action={`${base}/analisis`} csrf={csrf}>
                    <Field label="Dari" type="date" name="mulai" required />
                    <Field label="Sampai" type="date" name="selesai" required />
                    <Button>Buat laporan</Button>
                </Form>
                <div className="flex flex-wrap items-center gap-2 text-sm">
                    Laporan tersimpan:
                    {reports.map((x) => (
                        <Badge key={x.id} asChild variant="outline"><a href={`?laporan=${x.id}`}>{x.mulai} s.d. {x.selesai}</a></Badge>
                    ))}
                    {!reports.length && <span className="text-muted-foreground">belum ada.</span>}
                </div>
                {siap > 0 && <Button asChild variant="link" className="px-0"><a href={`${base}/usulan/unduh`}>Unduh {siap} harga yang disetujui (CSV)</a></Button>}
            </Panel>

            {hasil && (
                <>
                    <Report report={report} hasil={hasil} />
                    <Panel title="Usulan harga">
                        <DataTable
                            empty="Tidak ada harga yang perlu diubah."
                            head={['Produk', 'Harga lama', 'Harga baru', 'Status', '']}
                            rows={proposals.map((u) => [
                                u.produk, rp(u.harga_lama), rp(u.harga_baru), <Badge variant="secondary">{u.status}</Badge>,
                                u.status === 'menunggu' ? (
                                    <Form action={`${base}/usulan/${u.id}`} csrf={csrf} className="gap-2 print:hidden">
                                        <Button size="sm" name="status" value="disetujui">Setujui</Button>
                                        <Button size="sm" variant="outline" name="status" value="ditolak">Tolak</Button>
                                    </Form>
                                ) : u.status === 'disetujui' && (
                                    <Form action={`${base}/usulan/${u.id}/diterapkan`} csrf={csrf} className="print:hidden">
                                        <Button size="sm" variant="outline">Sudah diubah di toko</Button>
                                    </Form>
                                ),
                            ])}
                        />
                    </Panel>
                </>
            )}
        </>
    );
}