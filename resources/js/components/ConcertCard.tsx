import { Link } from '@inertiajs/react';
import { rupiah, type ConcertCardData } from '../types/models';

export const badges = {
    available: ['Tersedia', 'bg-go text-white'],
    low: ['Hampir habis', 'bg-wristband text-ink'],
    soldout: ['Tiket habis', 'bg-magenta text-white'],
} as const;

export function Poster({ concert }: { concert: ConcertCardData }) {
    return concert.poster ? (
        <img src={concert.poster} alt={`Poster ${concert.title}`} className="aspect-[4/5] w-full object-cover" />
    ) : (
        <div className="flex aspect-[4/5] w-full items-end bg-ink p-4 font-display text-2xl font-bold text-white">{concert.title}</div>
    );
}

export default function ConcertCard({ concert }: { concert: ConcertCardData }) {
    const [label, color] = badges[concert.status];

    return (
        <Link href={`/concerts/${concert.slug}`} className="flex flex-col overflow-hidden rounded-[14px] border border-line bg-white hover:border-ink">
            <Poster concert={concert} />
            <div className="flex flex-1 flex-col gap-1 p-4">
                <span className="text-xs text-muted">{concert.date}</span>
                <h3 className="font-display text-xl font-bold">{concert.title}</h3>
                <p className="flex-1 text-sm text-muted">{concert.venue}, {concert.city}</p>
                <div className="mt-2 flex items-center justify-between gap-2">
                    <span className="font-semibold tabular-nums">{rupiah(concert.price)}</span>
                    <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${color}`}>{label}</span>
                </div>
            </div>
        </Link>
    );
}
