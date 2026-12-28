import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AuthCard, { button, Field } from '../../components/AuthCard';
import { rupiah } from '../../types/models';
import { statusLabel } from './Orders';

interface Props {
    order: {
        code: string; status: string; total: number; buyer: string; email: string; concert: string;
        refundProblem: string | null; note: string | null;
        tickets: { id: number; holder: string | null; category: string; seat: string | null; code: string | null; state: string }[];
    };
}

export default function OrderShow({ order }: Props) {
    const { errors } = usePage().props;
    const [note, setNote] = useState('');
    const [confirming, setConfirming] = useState(false);
    const refundable = order.status === 'paid' || order.status === 'needs_refund';

    return (
        <AuthCard title={order.code}>
            <Link href="/organizer/orders" className="text-sm font-semibold text-primary">Kembali ke pesanan</Link>
            <p className="text-sm">{order.concert}<br />{order.buyer}, {order.email}<br />{statusLabel[order.status]}, {rupiah(order.total)}</p>

            <ul className="divide-y divide-line rounded-[14px] border border-line bg-white px-4 text-sm">
                {order.tickets.map((t) => (
                    <li key={t.id} className="flex justify-between gap-3 py-3">
                        <span>{t.holder ?? 'Belum diisi'}, {t.category}{t.seat && `, kursi ${t.seat}`}{t.code && ` (${t.code})`}</span>
                        <span className="font-semibold">{t.state}</span>
                    </li>
                ))}
            </ul>

            {order.note && <p className="text-sm">Catatan refund: {order.note}</p>}
            {errors?.refund && <p role="alert" className="text-sm text-magenta">{errors.refund}</p>}
            {refundable && order.refundProblem && <p className="text-sm text-muted">Tidak bisa di-refund: {order.refundProblem}</p>}

            {refundable && !order.refundProblem && !confirming && (
                <button type="button" className={button} onClick={() => setConfirming(true)}>Tandai sudah refund</button>
            )}
            {confirming && refundable && (
                <div role="dialog" aria-label="Konfirmasi refund" className="flex flex-col gap-3 rounded-[14px] border border-magenta bg-white p-4 text-sm">
                    <p>Pastikan {rupiah(order.total)} sudah lu transfer ke pembeli. Tiket akan hangus dan tidak bisa diurungkan.</p>
                    <Field label="Catatan (opsional)" value={note} onChange={(e) => setNote(e.target.value)} />
                    <button type="button" className={button} onClick={() => router.post(`/organizer/orders/${order.code}/refund`, { note }, { onFinish: () => setConfirming(false) })}>
                        Ya, sudah ditransfer
                    </button>
                    <button type="button" className="font-semibold text-primary" onClick={() => setConfirming(false)}>Batal</button>
                </div>
            )}
        </AuthCard>
    );
}
