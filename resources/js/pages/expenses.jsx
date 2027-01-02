import { Button } from '@/components/ui/button';
import { DataTable, Field, Form, Panel, rp, today } from '@/components/kit';

export default function Expenses({ base, csrf, old, data }) {
    const { rows, prev, next } = data;
    return (
        <>
            <Panel title="Catat pengeluaran">
                <p className="text-sm text-muted-foreground">
                    Catat biaya di luar modal produk, misalnya sewa, gaji, listrik, atau iklan. Bahan yang sudah dihitung sebagai modal satuan jangan dicatat lagi.
                </p>
                <Form action={`${base}/pengeluaran`} csrf={csrf}>
                    <Field label="Tanggal" type="date" name="tanggal" defaultValue={old.tanggal ?? today()} required />
                    <Field label="Kategori" name="kategori" maxLength={50} list="kategori" defaultValue={old.kategori ?? ''} required />
                    <datalist id="kategori">{['Sewa', 'Gaji', 'Listrik', 'Iklan', 'Biaya platform'].map((k) => <option key={k} value={k} />)}</datalist>
                    <Field label="Keterangan" name="keterangan" maxLength={150} defaultValue={old.keterangan ?? ''} />
                    <Field label="Jumlah (Rp)" type="number" min="1" name="jumlah" defaultValue={old.jumlah ?? ''} required />
                    <Button>Simpan</Button>
                </Form>
            </Panel>
            <Panel title="Daftar pengeluaran">
                <DataTable
                    empty="Belum ada pengeluaran."
                    head={['Tanggal', 'Kategori', 'Keterangan', 'Jumlah', '']}
                    rows={rows.map((x) => [
                        x.tanggal, x.kategori, x.keterangan, rp(x.jumlah),
                        <Form action={`${base}/pengeluaran/${x.id}`} csrf={csrf} method="delete" onSubmit={(e) => confirm('Hapus pengeluaran ini?') || e.preventDefault()}>
                            <Button size="sm" variant="ghost" className="text-destructive">Hapus</Button>
                        </Form>,
                    ])}
                />
                <div className="flex gap-2">
                    {prev && <Button asChild size="sm" variant="outline"><a href={prev}>Sebelumnya</a></Button>}
                    {next && <Button asChild size="sm" variant="outline"><a href={next}>Berikutnya</a></Button>}
                </div>
            </Panel>
        </>
    );
}