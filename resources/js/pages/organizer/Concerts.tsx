import { Head, Link, usePage } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import type { Paginated } from '../../types/models';

interface Row { id: number; title: string; status: 'draft' | 'published' | 'cancelled' }

const labels = { draft: 'Draf', published: 'Terbit', cancelled: 'Dibatalkan' };

export default function Concerts({ concerts }: { concerts: Paginated<Row> }) {
    const { status } = usePage<{ status?: string }>().props;

    return (
        <PublicLayout>
            <Head title="Konser saya" />
            <div className="mx-auto flex max-w-3xl flex-col gap-4 px-4 py-8">
                <div className="flex items-center justify-between gap-3">
                    <h1 className="font-display text-3xl font-bold">Konser saya</h1>
                    <Link href="/organizer/concerts/create" className="rounded-md bg-primary px-4 py-2 font-semibold text-white">Tambah konser</Link>
                </div>
                {status && <p role="status" className="text-sm font-semibold text-go">{status}</p>}
                {concerts.data.length === 0 ? (
                    <p className="rounded-[14px] border border-line bg-white p-8">Belum ada konser. Mulai dengan Tambah konser.</p>
                ) : (
                    <ul className="divide-y divide-line rounded-[14px] border border-line bg-white">
                        {concerts.data.map((c) => (
                            <li key={c.id} className="flex justify-between gap-3 p-4">
                                <Link href={`/organizer/concerts/${c.id}/edit`} className="font-semibold text-primary">{c.title}</Link>
                                <span className="text-sm text-muted">{labels[c.status]}</span>
                            </li>
                        ))}
                    </ul>
                )}
                <nav className="flex justify-between text-sm font-semibold">
                    {concerts.prev_page_url ? <Link href={concerts.prev_page_url}>Sebelumnya</Link> : <span />}
                    {concerts.next_page_url ? <Link href={concerts.next_page_url}>Berikutnya</Link> : <span />}
                </nav>
            </div>
        </PublicLayout>
    );
}
