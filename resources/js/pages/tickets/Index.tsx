import { Head, Link } from '@inertiajs/react';
import QRCode from 'qrcode';
import { useEffect, useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import type { Paginated } from '../../types/models';

interface Ticket { id: number; holder: string; category: string; seat: string | null; code: string | null; qr: string | null; state: string | null }
interface Order {
    code: string; title: string; date: string; venue: string;
    organizer: { name: string; contact_phone: string; contact_email: string };
    tickets: Ticket[];
}

const tabs = { upcoming: 'Akan datang', done: 'Selesai', refund: 'Refund' };

export default function Index({ tab, orders }: { tab: keyof typeof tabs; orders: Paginated<Order> }) {
    return (
        <PublicLayout>
            <Head title="Tiket kamu" />
            <div className="mx-auto flex max-w-2xl flex-col gap-4 px-4 py-8">
                <h1 className="font-display text-3xl font-bold">Tiket kamu</h1>
                <nav className="flex gap-4 border-b border-line text-sm font-semibold">
                    {(Object.keys(tabs) as (keyof typeof tabs)[]).map((key) => (
                        <Link key={key} href={`/tickets?tab=${key}`} aria-current={tab === key ? 'page' : undefined}
                            className={`border-b-2 py-2 ${tab === key ? 'border-primary text-primary' : 'border-transparent'}`}>
                            {tabs[key]}
                        </Link>
                    ))}
                </nav>

                {orders.data.length === 0 && <p className="rounded-[14px] border border-line bg-white p-8">Belum ada tiket di sini.</p>}

                {orders.data.map((o) => (
                    <section key={o.code} className="flex flex-col gap-3 rounded-[14px] border border-line bg-white p-5">
                        <div>
                            <h2 className="font-display text-xl font-bold">{o.title}</h2>
                            <p className="text-sm text-muted">{o.date}, {o.venue}. Pesanan {o.code}</p>
                        </div>
                        {tab === 'refund' && (
                            <p className="text-sm">Untuk refund, hubungi {o.organizer.name}: {o.organizer.contact_phone} atau {o.organizer.contact_email}.</p>
                        )}
                        {o.tickets.map((t) => <TicketRow key={t.id} ticket={t} />)}
                    </section>
                ))}

                <nav className="flex justify-between text-sm font-semibold">
                    {orders.prev_page_url ? <Link href={orders.prev_page_url}>Sebelumnya</Link> : <span />}
                    {orders.next_page_url ? <Link href={orders.next_page_url}>Berikutnya</Link> : <span />}
                </nav>
            </div>
        </PublicLayout>
    );
}

function TicketRow({ ticket }: { ticket: Ticket }) {
    const [image, setImage] = useState('');

    useEffect(() => {
        if (ticket.qr) QRCode.toDataURL(ticket.qr, { width: 480, margin: 2 }).then(setImage);
    }, [ticket.qr]);

    return (
        <div className="flex flex-wrap items-center gap-4 border-t border-line pt-3">
            {image && <img src={image} alt={`QR tiket ${ticket.holder}`} className="size-40" />}
            <div className="flex flex-col gap-1 text-sm">
                <p className="font-semibold">{ticket.holder}</p>
                <p>{ticket.category}{ticket.seat && `, kursi ${ticket.seat}`}</p>
                {ticket.code && <p className="font-mono text-lg font-bold">{ticket.code}</p>}
                {ticket.state && <p className="font-semibold text-magenta">{ticket.state}</p>}
                {image && <a href={image} download={`tiket-${ticket.code}.png`} className="font-semibold text-primary">Unduh QR</a>}
            </div>
        </div>
    );
}
