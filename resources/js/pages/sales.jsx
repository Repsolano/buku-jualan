import { Button } from '@/components/ui/button';
import { DataTable, Field, Form, Panel, rp, today } from '@/components/kit';

export default function Sales({ base, csrf, old, data }) {
    const { rows, edit, cari, prev, next } = data;
    const satuan = (total) => (edit && edit.qty ? Math.round(total / edit.qty) : '');
    const value = (name, fallback) => old[name] ?? fallback ?? '';

    return (
        <>
            <Panel title={edit ? 'Ubah penjualan' : 'Tambah penjualan'}>
                <Form action={`${base}/penjualan${edit ? `/${edit.id}` : ''}`} csrf={csrf}>
                    <Field label="Tanggal" type="date" name="tanggal" defaultValue={value('tanggal', edit?.tanggal ?? today())} required />
                    <Field label="Produk" name="produk" maxLength={100} defaultValue={value('produk', edit?.produk)} required />
                    <Field label="Kanal" name="kanal" maxLength={50} defaultValue={value('kanal', edit?.kanal)} required />
                    <Field label="Jumlah" type="number" min="0" name="qty" defaultValue={value('qty', edit?.qty)} required />
                    <Field label="Harga satuan" type="number" min="0" name="harga" defaultValue={value('harga', satuan(edit?.omzet))} required />
                    <Field label="Modal satuan" type="number" min="0" name="modal" defaultValue={value('modal', satuan(edit?.total_modal))} required />
                    <Button>Simpan</Button>
                    {edit && <Button asChild variant="ghost"><a href={`${base}/penjualan`}>Batal</a></Button>}
                </Form>
            </Panel>
            <Panel title="Daftar penjualan">
                <form className="flex items-end gap-3">
                    <Field label="Cari produk" name="cari" defaultValue={cari} />
                    <Button variant="outline">Cari</Button>
                </form>
                <DataTable
                    head={['Tanggal', 'Produk', 'Kanal', 'Jumlah', 'Omzet', '']}
                    rows={rows.map((x) => [
                        x.tanggal, x.produk, x.kanal, x.qty, rp(x.omzet),
                        <div className="flex gap-2">
                            <Button asChild size="sm" variant="outline"><a href={`?ubah=${x.id}`}>Ubah</a></Button>
                            <Form action={`${base}/penjualan/${x.id}`} csrf={csrf} method="delete" onSubmit={(e) => confirm('Hapus baris ini?') || e.preventDefault()}>
                                <Button size="sm" variant="ghost" className="text-destructive">Hapus</Button>
                            </Form>
                        </div>,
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