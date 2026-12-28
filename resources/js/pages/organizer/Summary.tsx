import { Head, router } from '@inertiajs/react';
import PublicLayout from '../../layouts/PublicLayout';
import { rupiah } from '../../types/models';

interface Props {
    concertId: number | null;
    concerts: { id: number; title: string }[];
    stats: { sold: number; revenue: number; waiting: number; checkedIn: number };
    chart: { label: string; tickets: number }[];
}

export default function Summary({ concertId, concerts, stats, chart }: Props) {
    const max = Math.max(1, ...chart.map((d) => d.tickets));
    const cards = [
        ['Tiket terjual', stats.sold],
        ['Pendapatan', rupiah(stats.revenue)],
        ['Menunggu bayar', stats.waiting],
        ['Sudah masuk', stats.checkedIn],
    ];

    return (
        <PublicLayout>
            <Head title="Ringkasan" />
            <div className="mx-auto flex max-w-3xl flex-col gap-4 px-4 py-8">
                <h1 className="font-display text-3xl font-bold">Ringkasan</h1>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <select aria-label="Konser" value={concertId ?? ''} className="h-11 rounded-md border border-line bg-white px-3 text-sm"
                        onChange={(e) => router.get('/organizer/summary', e.target.value ? { concert: e.target.value } : {}, { replace: true })}>
                        <option value="">Semua konser</option>
                        {concerts.map((c) => <option key={c.id} value={c.id}>{c.title}</option>)}
                    </select>
                    <a href={`/organizer/summary/export${concertId ? `?concert=${concertId}` : ''}`} className="text-sm font-semibold text-primary">Ekspor CSV</a>
                </div>

                <dl className="grid grid-cols-2 gap-3">
                    {cards.map(([label, value]) => (
                        <div key={label} className="rounded-[14px] border border-line bg-white p-4">
                            <dt className="text-sm text-muted">{label}</dt>
                            <dd className="font-display text-2xl font-bold tabular-nums">{value}</dd>
                        </div>
                    ))}
                </dl>

                <section className="rounded-[14px] border border-line bg-white p-4">
                    <h2 className="mb-3 font-display text-xl font-bold">Tiket terjual per hari</h2>
                    <div className="overflow-x-auto">
                        <ol className="flex min-w-[32rem] items-end gap-2">
                            {chart.map((d) => (
                                <li key={d.label} className="flex flex-1 flex-col items-center gap-1 text-xs">
                                    <span className="tabular-nums">{d.tickets}</span>
                                    <div className="w-full rounded-t bg-primary" style={{ height: `${(d.tickets / max) * 9}rem` }} />
                                    <span className="text-muted">{d.label}</span>
                                </li>
                            ))}
                        </ol>
                    </div>
                </section>
            </div>
        </PublicLayout>
    );
}
