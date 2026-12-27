import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { button } from '../../components/AuthCard';
import SeatMap from '../../components/SeatMap';
import PublicLayout from '../../layouts/PublicLayout';
import type { Seat } from '../../types/models';

interface Props {
    concert: { id: number; title: string; status: string };
    category: { id: number; name: string; quota: number };
    seats: Seat[];
}

export default function SeatEditor({ concert, category, seats }: Props) {
    const { status, errors } = usePage<{ status?: string }>().props;
    const [selected, setSelected] = useState<number[]>([]);
    const locked = concert.status === 'cancelled';

    const save = (blocked: boolean) =>
        router.post(`/organizer/concerts/${concert.id}/categories/${category.id}/seats`, { seat_ids: selected, blocked },
            { preserveScroll: true, onSuccess: () => setSelected([]) });

    return (
        <PublicLayout>
            <Head title={`Denah ${category.name}`} />
            <div className="mx-auto flex max-w-[1200px] flex-col gap-4 px-4 py-8">
                <Link href={`/organizer/concerts/${concert.id}/edit`} className="text-sm font-semibold text-primary">Kembali ke {concert.title}</Link>
                <h1 className="font-display text-3xl font-bold">Denah {category.name}</h1>
                <p className="text-sm">Kuota {category.quota} kursi. Pilih kursi, lalu blokir atau buka blokirnya.</p>
                {status && <p role="status" className="text-sm font-semibold text-go">{status}</p>}
                {errors?.seat_ids && <p role="alert" className="text-sm text-magenta">{errors.seat_ids}</p>}

                <div className="rounded-[14px] border border-line bg-white p-4">
                    <SeatMap seats={seats} selected={selected}
                        canSelect={(s) => !locked && (s.status === 'available' || s.status === 'blocked')}
                        onToggle={(s) => setSelected((old) => old.includes(s.id) ? old.filter((id) => id !== s.id) : [...old, s.id])} />
                </div>

                {selected.length > 0 && (
                    <div className="flex flex-wrap items-center gap-4">
                        <span className="text-sm">{selected.length} kursi dipilih</span>
                        <button type="button" className={button} onClick={() => save(true)}>Blokir</button>
                        <button type="button" className="text-sm font-semibold text-primary" onClick={() => save(false)}>Buka blokir</button>
                    </div>
                )}
            </div>
        </PublicLayout>
    );
}
