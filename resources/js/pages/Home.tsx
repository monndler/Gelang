import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ConcertCard, { Poster } from '../components/ConcertCard';
import PublicLayout from '../layouts/PublicLayout';
import { rupiah, type ConcertCardData, type Filters, type Paginated } from '../types/models';

interface Props {
    filters: Filters;
    hero: ConcertCardData | null;
    concerts: Paginated<ConcertCardData>;
    cities: string[];
    months: string[];
}

const field = 'h-11 w-full rounded-md border border-line bg-white px-3 text-sm';
const monthName = (m: string) => new Date(`${m}-01T00:00:00`).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });

export default function Home({ filters, hero, concerts, cities, months }: Props) {
    const [q, setQ] = useState(filters.q ?? '');
    const selected = filters.cities ?? [];

    const apply = (change: Filters) =>
        router.get('/', { ...filters, ...change }, { preserveState: true, preserveScroll: true, replace: true });

    const search = (
        <form onSubmit={(e) => { e.preventDefault(); apply({ q }); }}>
            <input type="search" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Cari artis, kota, atau venue" aria-label="Cari konser" className={field} />
        </form>
    );

    return (
        <PublicLayout search={search}>
            {hero && (
                <section className="border-b border-line bg-white">
                    <div className="mx-auto grid max-w-[1200px] items-center gap-6 px-4 py-8 md:grid-cols-12 md:px-6">
                        <div className="flex flex-col items-start gap-3 md:col-span-8">
                            <p className="text-sm text-muted">{hero.date} · {hero.city}</p>
                            <h1 className="font-display text-4xl font-bold lg:text-6xl">{hero.title}</h1>
                            <p>{hero.venue}</p>
                            <p className="font-display text-2xl font-bold">Mulai {rupiah(hero.price)}</p>
                            <Link href={`/concerts/${hero.slug}`} className="rounded-md bg-primary px-6 py-3 font-semibold text-white">Lihat detail</Link>
                        </div>
                        <div className="mx-auto w-full max-w-xs overflow-hidden rounded-[14px] md:col-span-4">
                            <Poster concert={hero} />
                        </div>
                    </div>
                </section>
            )}

            <div className="mx-auto grid max-w-[1200px] items-start gap-6 px-4 py-10 md:grid-cols-12 md:px-6">
                <aside className="flex flex-col gap-4 rounded-[14px] border border-line bg-white p-4 md:col-span-3">
                    <div className="flex justify-between">
                        <h2 className="font-display text-xl font-bold">Filter</h2>
                        <Link href="/" className="text-sm font-semibold text-primary">Reset</Link>
                    </div>
                    <fieldset className="flex flex-col gap-2 text-sm">
                        <legend className="mb-2 font-semibold">Kota</legend>
                        {cities.map((city) => (
                            <label key={city} className="flex items-center gap-2">
                                <input type="checkbox" checked={selected.includes(city)}
                                    onChange={(e) => apply({ cities: e.target.checked ? [...selected, city] : selected.filter((c) => c !== city) })} />
                                {city}
                            </label>
                        ))}
                    </fieldset>
                    <select aria-label="Bulan" value={filters.month ?? ''} onChange={(e) => apply({ month: e.target.value })} className={field}>
                        <option value="">Semua bulan</option>
                        {months.map((m) => <option key={m} value={m}>{monthName(m)}</option>)}
                    </select>
                    <select aria-label="Rentang harga" value={filters.price ?? ''} onChange={(e) => apply({ price: e.target.value })} className={field}>
                        <option value="">Semua harga</option>
                        <option value="low">Di bawah Rp250.000</option>
                        <option value="mid">Rp250.000 sampai Rp500.000</option>
                        <option value="high">Di atas Rp500.000</option>
                    </select>
                </aside>

                <section className="flex flex-col gap-4 md:col-span-9">
                    <div className="flex items-center justify-between gap-3">
                        <p className="text-sm font-semibold">{concerts.total} konser</p>
                        <select aria-label="Urutkan" value={filters.sort ?? 'date'} onChange={(e) => apply({ sort: e.target.value })} className={`${field} max-w-52`}>
                            <option value="date">Jadwal terdekat</option>
                            <option value="cheap">Harga terendah</option>
                            <option value="expensive">Harga tertinggi</option>
                        </select>
                    </div>

                    {concerts.data.length === 0 ? (
                        <p className="rounded-[14px] border border-line bg-white p-8">Tidak ada konser yang cocok. Coba reset filter.</p>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {concerts.data.map((c) => <ConcertCard key={c.slug} concert={c} />)}
                        </div>
                    )}

                    {concerts.last_page > 1 && (
                        <nav className="flex justify-between text-sm font-semibold">
                            {concerts.prev_page_url ? <Link href={concerts.prev_page_url}>Sebelumnya</Link> : <span />}
                            <span>{concerts.current_page} / {concerts.last_page}</span>
                            {concerts.next_page_url ? <Link href={concerts.next_page_url}>Berikutnya</Link> : <span />}
                        </nav>
                    )}
                </section>
            </div>
        </PublicLayout>
    );
}
