import { Head, Link } from '@inertiajs/react';
import PublicLayout from '../layouts/PublicLayout';
import { rupiah } from '../types/models';

interface Props {
    concert: {
        slug: string;
        title: string;
        artist: string;
        description: string | null;
        terms: string | null;
        lineup: string[];
        poster: string | null;
        date: string;
        startsAt: string;
        doorsAt: string | null;
        sales: 'open' | 'soon' | 'closed' | 'cancelled';
        salesStart: string | null;
    };
    venue: { name: string; address: string; city: string; latitude: number | null; longitude: number | null };
    organizer: { name: string; contact_phone: string | null; contact_email: string | null };
    categories: { id: number; name: string; type: 'seated' | 'standing'; price: number; remaining: number }[];
}

const card = 'rounded-[14px] border border-line bg-white p-5';
const heading = 'mb-3 font-display text-xl font-bold';

export default function ConcertShow({ concert, venue, organizer, categories }: Props) {
    const soldOut = categories.every((c) => c.remaining === 0);
    const status = {
        cancelled: 'Konser dibatalkan',
        soon: `Penjualan dibuka ${concert.salesStart}`,
        closed: 'Penjualan sudah ditutup',
        open: soldOut ? 'Tiket habis' : null,
    }[concert.sales];

    const place = venue.latitude && venue.longitude ? `${venue.latitude},${venue.longitude}` : `${venue.name}, ${venue.address}`;
    const whatsapp = organizer.contact_phone?.replace(/\D/g, '').replace(/^0/, '62');

    return (
        <PublicLayout>
            <Head title={concert.title} />

            <div className="mx-auto grid max-w-[1200px] items-start gap-6 px-4 py-8 md:grid-cols-12 md:px-6">
                <div className="flex flex-col gap-6 md:col-span-8">
                    <Link href="/" className="text-sm font-semibold text-primary">Kembali ke daftar konser</Link>

                    <header className="flex flex-col gap-2">
                        <h1 className="font-display text-4xl font-bold lg:text-5xl">{concert.title}</h1>
                        {concert.artist !== concert.title && <p className="text-lg">{concert.artist}</p>}
                        <p>{concert.date}</p>
                        <p className="text-sm text-muted">
                            {concert.doorsAt && `Pintu dibuka ${concert.doorsAt}, `}mulai {concert.startsAt}
                        </p>
                    </header>

                    {concert.poster && (
                        <img src={concert.poster} alt={`Poster ${concert.title}`} className="w-full max-w-md rounded-[14px]" />
                    )}

                    {concert.description && <p className="max-w-[70ch] whitespace-pre-line">{concert.description}</p>}

                    {concert.lineup.length > 0 && (
                        <section className={card}>
                            <h2 className={heading}>Lineup</h2>
                            <ul className="flex flex-col gap-1">
                                {concert.lineup.map((name) => <li key={name}>{name}</li>)}
                            </ul>
                        </section>
                    )}

                    <section className={card}>
                        <h2 className={heading}>{venue.name}</h2>
                        <p className="mb-3 text-sm">{venue.address.includes(venue.city) ? venue.address : `${venue.address}, ${venue.city}`}</p>
                        <iframe
                            title={`Peta ${venue.name}`}
                            src={`https://maps.google.com/maps?q=${encodeURIComponent(place)}&z=15&output=embed`}
                            className="h-64 w-full rounded-md border border-line"
                            loading="lazy"
                        />
                    </section>

                    {concert.terms && (
                        <section className={card}>
                            <h2 className={heading}>Syarat dan ketentuan</h2>
                            <p className="max-w-[70ch] whitespace-pre-line text-sm">{concert.terms}</p>
                        </section>
                    )}
                </div>

                <aside className="flex flex-col gap-4 md:sticky md:top-6 md:col-span-4">
                    <section className={card}>
                        <h2 className={heading}>Tiket</h2>
                        <ul className="divide-y divide-line">
                            {categories.map((c) => (
                                <li key={c.id} className="flex justify-between gap-3 py-3">
                                    <div>
                                        <p className="font-semibold">{c.name}</p>
                                        <p className="text-sm text-muted">
                                            {c.type === 'seated' ? 'Berkursi' : 'Berdiri'}, {c.remaining > 0 ? `sisa ${c.remaining}` : 'habis'}
                                        </p>
                                    </div>
                                    <p className="font-display font-bold">{rupiah(c.price)}</p>
                                </li>
                            ))}
                        </ul>
                        {status && <p role="status" className="mt-2 text-sm font-semibold">{status}</p>}
                        {!status && (
                            <Link href={`/concerts/${concert.slug}/tickets`} className="mt-3 block rounded-md bg-primary px-6 py-3 text-center font-semibold text-white">Pilih tiket</Link>
                        )}
                    </section>

                    <section className={`${card} text-sm`}>
                        <h2 className={heading}>Kontak panitia</h2>
                        <p className="font-semibold">{organizer.name}</p>
                        {whatsapp && (
                            <p><a href={`https://wa.me/${whatsapp}`} target="_blank" rel="noreferrer" className="font-semibold text-primary">WhatsApp {organizer.contact_phone}</a></p>
                        )}
                        {organizer.contact_email && (
                            <p><a href={`mailto:${organizer.contact_email}`} className="font-semibold text-primary">{organizer.contact_email}</a></p>
                        )}
                    </section>
                </aside>
            </div>
        </PublicLayout>
    );
}
