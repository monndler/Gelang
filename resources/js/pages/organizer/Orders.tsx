import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import { rupiah, type Paginated } from '../../types/models';

interface Row { code: string; buyer: string; concert: string; total: number; status: string }
interface Filters { q?: string; status?: string; concert?: string }

export const statusLabel: Record<string, string> = {
    pending: 'Menunggu bayar', paid: 'Lunas', expired: 'Kedaluwarsa', failed: 'Gagal',
    needs_refund: 'Perlu refund', refunded: 'Sudah refund',
};

const field = 'h-11 rounded-md border border-line bg-white px-3 text-sm';

export default function Orders({ orders, concerts, filters }: { orders: Paginated<Row>; concerts: { id: number; title: string }[]; filters: Filters }) {
    const [q, setQ] = useState(filters.q ?? '');
    const apply = (change: Filters) => router.get('/organizer/orders', { ...filters, ...change }, { preserveState: true, replace: true });

    return (
        <PublicLayout>
            <Head title="Pesanan" />
            <div className="mx-auto flex max-w-[1200px] flex-col gap-4 px-4 py-8">
                <h1 className="font-display text-3xl font-bold">Pesanan</h1>
                <form className="flex flex-wrap gap-3" onSubmit={(e) => { e.preventDefault(); apply({ q }); }}>
                    <input type="search" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Kode, nama, atau email" aria-label="Cari pesanan" className={field} />
                    <select aria-label="Status" value={filters.status ?? ''} onChange={(e) => apply({ q, status: e.target.value })} className={field}>
                        <option value="">Semua status</option>
                        {Object.entries(statusLabel).map(([key, label]) => <option key={key} value={key}>{label}</option>)}
                    </select>
                    <select aria-label="Konser" value={filters.concert ?? ''} onChange={(e) => apply({ q, concert: e.target.value })} className={field}>
                        <option value="">Semua konser</option>
                        {concerts.map((c) => <option key={c.id} value={c.id}>{c.title}</option>)}
                    </select>
                </form>

                {orders.data.length === 0 ? (
                    <p className="rounded-[14px] border border-line bg-white p-8">Tidak ada pesanan yang cocok.</p>
                ) : (
                    <ul className="divide-y divide-line rounded-[14px] border border-line bg-white">
                        {orders.data.map((o) => (
                            <li key={o.code} className="flex flex-wrap justify-between gap-3 p-4 text-sm">
                                <div>
                                    <Link href={`/organizer/orders/${o.code}`} className="font-semibold text-primary">{o.code}</Link>
                                    <p className="text-muted">{o.buyer}, {o.concert}</p>
                                </div>
                                <div className="text-right">
                                    <p className="font-semibold">{rupiah(o.total)}</p>
                                    <p className={o.status === 'needs_refund' ? 'font-semibold text-magenta' : 'text-muted'}>{statusLabel[o.status]}</p>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
                <nav className="flex justify-between text-sm font-semibold">
                    {orders.prev_page_url ? <Link href={orders.prev_page_url}>Sebelumnya</Link> : <span />}
                    {orders.next_page_url ? <Link href={orders.next_page_url}>Berikutnya</Link> : <span />}
                </nav>
            </div>
        </PublicLayout>
    );
}
