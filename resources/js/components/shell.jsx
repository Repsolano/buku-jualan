import { useState } from 'react';
import { Moon, Sun } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

const menu = [['dashboard', 'Laporan', ''], ['sales', 'Penjualan', '/penjualan'], ['expenses', 'Pengeluaran', '/pengeluaran']];

export default function Shell({ halaman, base, ok, errors, children }) {
    const [dark, setDark] = useState(document.documentElement.classList.contains('dark'));
    const toggle = () => {
        const next = !dark;
        document.documentElement.classList.toggle('dark', next);
        try { localStorage.setItem('tema', next ? 'dark' : 'light'); } catch {}
        setDark(next);
    };

    return (
        <div className="mx-auto max-w-5xl space-y-4 px-4 pb-12">
            <header className="flex flex-wrap items-center gap-2 py-5 print:hidden">
                <h1 className="mr-auto text-xl font-semibold tracking-tight">Buku Jualan</h1>
                {menu.map(([id, label, path]) => (
                    <Button key={id} asChild size="sm" variant={halaman === id ? 'secondary' : 'ghost'}>
                        <a href={base + path || '/'}>{label}</a>
                    </Button>
                ))}
                <Button variant="outline" size="icon" onClick={toggle} aria-label="Ganti tema terang atau gelap">
                    {dark ? <Sun /> : <Moon />}
                </Button>
            </header>
            {ok && <Alert role="status"><AlertDescription>{ok}</AlertDescription></Alert>}
            {errors.map((e) => <Alert key={e} variant="destructive"><AlertDescription>{e}</AlertDescription></Alert>)}
            {children}
        </div>
    );
}