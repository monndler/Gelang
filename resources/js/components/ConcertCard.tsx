import { Link } from '@inertiajs/react';
import { rupiah, type ConcertCardData } from '../types/models';

export const badges = {
    available: ['Tersedia', 'bg-go text-white'],
    low: ['Hampir habis', 'bg-wristband text-[#111]'],
    soldout: ['Tiket habis', 'bg-magenta text-white'],
} as const;

// Warna kertas tiket. Dipilih dari slug supaya tiap konser selalu sama warnanya.
const stocks = ['bg-[#f5f2e9]', 'bg-[#bac32e]', 'bg-[#6ba8a0]', 'bg-[#b9b8a7]'];
const stock = (slug: string) => stocks[[...slug].reduce((n, ch) => n + ch.charCodeAt(0), 0) % stocks.length];

const stripes = 'bg-[repeating-linear-gradient(90deg,#111_0_3px,transparent_3px_5px,#111_5px_6px,transparent_6px_10px)]';

export function Poster({ concert }: { concert: ConcertCardData }) {
    return concert.poster ? (
        <img src={concert.poster} alt={`Poster ${concert.title}`} className="aspect-[4/5] w-full object-cover" />
    ) : (
        <div className={`flex aspect-[4/5] w-full flex-col justify-between gap-2 overflow-hidden p-4 font-display font-extrabold uppercase text-[#111] ${stock(concert.slug)}`}>
            <span className="text-xl leading-none">Ge<br />lang.</span>
            <span className="break-words text-2xl leading-none">{concert.title}</span>
            <span aria-hidden="true" className={`h-8 w-full shrink-0 ${stripes}`} />
        </div>
    );
}

export default function ConcertCard({ concert }: { concert: ConcertCardData }) {
    const [label, color] = badges[concert.status];

    return (
        <Link href={`/concerts/${concert.slug}`} className={`group flex min-w-0 flex-col text-[#111] transition hover:-translate-y-1 ${stock(concert.slug)}`}>
            <div className="p-2 [&>*]:aspect-square">
                <Poster concert={concert} />
            </div>

            {/* Garis sobek dengan takik kiri dan kanan */}
            <div aria-hidden="true" className="relative mx-4 border-t-2 border-dashed border-[#111]/50">
                <span className="absolute -left-6 -top-2.5 size-4 rotate-45 bg-paper" />
                <span className="absolute -right-6 -top-2.5 size-4 rotate-45 bg-paper" />
            </div>

            <div className="flex flex-1 flex-col gap-1 p-3 pt-4">
                <h3 className="break-words font-display text-base font-extrabold uppercase">{concert.title}</h3>
                <p className="flex-1 text-sm">{concert.venue}, {concert.city}</p>
                <p className="text-sm font-semibold">{concert.date}</p>
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <span className="font-display font-extrabold tabular-nums">{rupiah(concert.price)}</span>
                    <span className={`px-2 py-1 text-xs font-semibold ${color}`}>{label}</span>
                </div>
            </div>
        </Link>
    );
}