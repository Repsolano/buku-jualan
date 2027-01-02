import { useId } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { cn } from '@/lib/utils';

export const rp = (n) => (n < 0 ? '-' : '') + 'Rp' + Math.abs(Math.round(n)).toLocaleString('id-ID');
export const today = () => new Date().toLocaleDateString('en-CA');

export function Panel({ title, className, children }) {
    return (
        <Card className={cn('print:border-0 print:shadow-none', className)}>
            {title && <CardHeader><CardTitle>{title}</CardTitle></CardHeader>}
            <CardContent className="space-y-4">{children}</CardContent>
        </Card>
    );
}

export function Field({ label, className, ...props }) {
    const id = useId();
    return (
        <div className={cn('grid gap-2', className)}>
            <Label htmlFor={id}>{label}</Label>
            <Input id={id} {...props} />
        </div>
    );
}

export function Form({ action, csrf, method, className, children, ...props }) {
    return (
        <form method="post" action={action} className={cn('flex flex-wrap items-end gap-3', className)} {...props}>
            <input type="hidden" name="_token" value={csrf} />
            {method && <input type="hidden" name="_method" value={method} />}
            {children}
        </form>
    );
}

export function DataTable({ head, rows, empty = 'Belum ada data.' }) {
    return (
        <Table>
            <TableHeader>
                <TableRow>{head.map((h, i) => <TableHead key={i}>{h}</TableHead>)}</TableRow>
            </TableHeader>
            <TableBody>
                {rows.map((cells, i) => (
                    <TableRow key={i}>
                        {cells.map((c, j) => <TableCell key={j} className="whitespace-normal">{c}</TableCell>)}
                    </TableRow>
                ))}
                {!rows.length && <TableRow><TableCell colSpan={head.length}>{empty}</TableCell></TableRow>}
            </TableBody>
        </Table>
    );
}