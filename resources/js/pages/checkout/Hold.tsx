import { Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { button, Field } from '../../components/AuthCard';
import PublicLayout from '../../layouts/PublicLayout';
import { rupiah } from '../../types/models';

interface Props {
    order: {
        code: string; total: number; status: string; expiresAt: string; email: string; qrUrl: string | null;
        items: { id: number; category: string; seat: string | null; price: number; holder: string }[];
    };
    concert: { slug: string; title: string };
    organizer: { name: string; contact_phone: string; contact_email: string };
}

export default function Hold({ order, concert, organizer }: Props) {
    const { errors: pageErrors } = usePage().props;
    const [now, setNow] = useState(Date.now());
    const { data, setData, post, processing, errors } = useForm({
        email: order.email,
        holders: Object.fromEntries(order.items.map((i) => [i.id, i.holder])) as Record<number, string>,
    });
    usePoll(5000, { only: ['order'] });
    useEffect(() => {
        const timer = setInterval(() => setNow(Date.now()), 1000);
        return () => clearInterval(timer);
    }, []);

    const left = Math.max(0, Math.floor((new Date(order.expiresAt).getTime() - now) / 1000));
    const pending = order.status === 'pending';
    const active = pending && left > 0;
    const clock = `${String(Math.floor(left / 60)).padStart(2, '0')}:${String(left % 60).padStart(2, '0')}`;
    const title = order.status === 'paid' ? 'Pembayaran berhasil'
        : order.status === 'needs_refund' ? 'Pembayaran perlu di-refund'
        : active ? (order.qrUrl ? 'Bayar dengan QRIS' : 'Data penonton')
        : 'Pesanan tidak aktif';

    return (
        <PublicLayout>
            <Head title={title} />
            <div className="mx-auto flex max-w-xl flex-col gap-4 px-4 py-8">
                <h1 className="font-display text-3xl font-bold">{title}</h1>
                <p>{concert.title}, kode {order.code}</p>
                {active && <p className="font-display text-4xl font-bold tabular-nums">{clock}</p>}
                {pageErrors?.payment && <p role="alert" className="text-sm font-semibold text-magenta">{pageErrors.payment}</p>}

                {order.status === 'paid' && <p>Tiket kamu sudah diterbitkan. Halaman e-ticket segera hadir.</p>}
                {order.status === 'needs_refund' && (
                    <p>Tiket sudah tidak tersedia saat pembayaran masuk. Hubungi {organizer.name} di {organizer.contact_phone} atau {organizer.contact_email}.</p>
                )}

                <ul className="divide-y divide-line rounded-[14px] border border-line bg-white px-5">
                    {order.items.map((i) => (
                        <li key={i.id} className="flex justify-between gap-3 py-3">
                            <span>{i.category}{i.seat && `, kursi ${i.seat}`}{i.holder && ` (${i.holder})`}</span>
                            <span>{rupiah(i.price)}</span>
                        </li>
                    ))}
                    <li className="flex justify-between py-3 font-bold"><span>Total</span><span>{rupiah(order.total)}</span></li>
                </ul>

                {active && !order.qrUrl && (
                    <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); post(`/orders/${order.code}/pay`, { preserveScroll: true }); }}>
                        {order.items.map((i, n) => (
                            <Field key={i.id} label={`Nama pemegang tiket ${n + 1}${i.seat ? ` (kursi ${i.seat})` : ''}`} required
                                value={data.holders[i.id]} onChange={(e) => setData('holders', { ...data.holders, [i.id]: e.target.value })}
                                error={(errors as Record<string, string>)[`holders.${i.id}`]} />
                        ))}
                        <Field label="Email pengiriman e-ticket" type="email" required value={data.email} onChange={(e) => setData('email', e.target.value)} error={errors.email} />
                        <button className={button} disabled={processing}>Buat QRIS</button>
                    </form>
                )}

                {active && order.qrUrl && (
                    <div className="flex flex-col items-center gap-3 rounded-[14px] border border-line bg-white p-5">
                        <p className="text-sm">Penerima: <strong>{organizer.name}</strong></p>
                        <img src={order.qrUrl} alt="Kode QRIS pembayaran" className="w-full max-w-xs" />
                        <a href={`/orders/${order.code}/qr`} className="text-sm font-semibold text-primary">Simpan QR</a>
                        <button type="button" className={button} onClick={() => router.post(`/orders/${order.code}/check`, {}, { preserveScroll: true })}>
                            Cek status pembayaran
                        </button>
                        <p className="text-xs text-muted">Halaman ini berubah sendiri setelah pembayaran masuk.</p>
                    </div>
                )}

                {order.status !== 'paid' && order.status !== 'needs_refund' && (
                    <div className="flex gap-4 text-sm font-semibold">
                        <Link href={`/concerts/${concert.slug}/tickets`} className="text-primary">{active ? 'Ubah pilihan' : 'Pilih tiket lagi'}</Link>
                        {active && (
                            <button type="button" className="text-magenta" onClick={() => confirm('Lepas tiket yang ditahan? Jangan batalkan kalau sudah membayar.') && router.delete(`/orders/${order.code}`)}>
                                Batalkan
                            </button>
                        )}
                    </div>
                )}
            </div>
        </PublicLayout>
    );
}
