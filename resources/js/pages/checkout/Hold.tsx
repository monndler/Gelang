import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import PublicLayout from '../../layouts/PublicLayout';
import { rupiah } from '../../types/models';

interface Props {
    order: {
        code: string; total: number; status: string; expiresAt: string;
        items: { id: number; category: string; seat: string | null; price: number }[];
    };
    concert: { slug: string; title: string };
}

export default function Hold({ order, concert }: Props) {
    const [now, setNow] = useState(Date.now());
    useEffect(() => {
        const timer = setInterval(() => setNow(Date.now()), 1000);
        return () => clearInterval(timer);
    }, []);

    const left = Math.max(0, Math.floor((new Date(order.expiresAt).getTime() - now) / 1000));
    const active = order.status === 'pending' && left > 0;
    const clock = `${String(Math.floor(left / 60)).padStart(2, '0')}:${String(left % 60).padStart(2, '0')}`;

    return (
        <PublicLayout>
            <Head title="Tiket ditahan" />
            <div className="mx-auto flex max-w-xl flex-col gap-4 px-4 py-8">
                <h1 className="font-display text-3xl font-bold">{active ? 'Tiket kamu ditahan' : 'Waktu tahan sudah habis'}</h1>
                <p>{concert.title}, kode {order.code}</p>
                {active && <p className="font-display text-4xl font-bold tabular-nums">{clock}</p>}

                <ul className="divide-y divide-line rounded-[14px] border border-line bg-white px-5">
                    {order.items.map((i) => (
                        <li key={i.id} className="flex justify-between gap-3 py-3">
                            <span>{i.category}{i.seat && `, kursi ${i.seat}`}</span>
                            <span>{rupiah(i.price)}</span>
                        </li>
                    ))}
                    <li className="flex justify-between py-3 font-bold"><span>Total</span><span>{rupiah(order.total)}</span></li>
                </ul>

                {active && <p className="text-sm text-muted">Pengisian data penonton dan pembayaran QRIS segera hadir.</p>}
                <div className="flex gap-4 text-sm font-semibold">
                    <Link href={`/concerts/${concert.slug}/tickets`} className="text-primary">{active ? 'Ubah pilihan' : 'Pilih tiket lagi'}</Link>
                    {active && (
                        <button type="button" className="text-magenta" onClick={() => confirm('Lepas tiket yang ditahan?') && router.delete(`/orders/${order.code}`)}>
                            Batalkan
                        </button>
                    )}
                </div>
            </div>
        </PublicLayout>
    );
}
