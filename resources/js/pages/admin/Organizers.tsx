import { Head, Link, router, usePage } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import type { Paginated } from '../../types/models';

interface Row {
    id: number;
    name: string;
    pic_name: string;
    contact_email: string;
    contact_phone: string;
    status: 'pending' | 'active' | 'disabled';
}

const labels = { pending: 'Menunggu', active: 'Aktif', disabled: 'Nonaktif' };

export default function Organizers({ organizers }: { organizers: Paginated<Row> }) {
    const { status } = usePage<{ status?: string }>().props;

    const act = (row: Row, action: 'approve' | 'disable') => {
        if (action === 'disable' && !confirm(`Nonaktifkan ${row.name}? Konsernya akan hilang dari katalog.`)) return;
        router.post(`/admin/organizers/${row.id}/${action}`, {}, { preserveScroll: true });
    };

    return (
        <PublicLayout>
            <Head title="Penyelenggara" />
            <div className="mx-auto flex max-w-[1200px] flex-col gap-4 px-4 py-8 md:px-6">
                <h1 className="font-display text-3xl font-bold">Penyelenggara</h1>
                {status && <p role="status" className="text-sm font-semibold text-go">{status}</p>}
                <ul className="divide-y divide-line rounded-[14px] border border-line bg-white">
                    {organizers.data.map((row) => (
                        <li key={row.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                            <div>
                                <p className="font-semibold">{row.name} ({labels[row.status]})</p>
                                <p className="text-sm text-muted">{row.pic_name}, {row.contact_email}, {row.contact_phone}</p>
                            </div>
                            <div className="flex gap-4 text-sm font-semibold">
                                {row.status !== 'active' && <button type="button" onClick={() => act(row, 'approve')} className="text-primary">Setujui</button>}
                                {row.status !== 'disabled' && <button type="button" onClick={() => act(row, 'disable')} className="text-magenta">Nonaktifkan</button>}
                            </div>
                        </li>
                    ))}
                </ul>
                <nav className="flex justify-between text-sm font-semibold">
                    {organizers.prev_page_url ? <Link href={organizers.prev_page_url}>Sebelumnya</Link> : <span />}
                    {organizers.next_page_url ? <Link href={organizers.next_page_url}>Berikutnya</Link> : <span />}
                </nav>
            </div>
        </PublicLayout>
    );
}
