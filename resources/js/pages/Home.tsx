import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import ConcertCard from '../components/ConcertCard';
import PublicLayout from '../layouts/PublicLayout';
import { rupiah, type ConcertCardData, type Filters, type Paginated } from '../types/models';

interface Props {
    filters: Filters;
    hero: ConcertCardData | null;
    concerts: Paginated<ConcertCardData>;
    cities: string[];
    months: string[];
}

const field = 'h-11 w-full rounded-md border border-line bg-paper px-3 text-sm';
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
            <div data-stage />
            {hero && (
                <section className="overflow-hidden px-4 pt-14 text-center md:pt-20">
                    <h1 className="mx-auto max-w-3xl font-display text-4xl font-extrabold md:text-6xl"><span className="text-primary">Nikmati</span> musik favoritmu di <span className="text-primary">konser</span> terbaik</h1>
                    <p className="mt-4 text-muted">Terdekat: {hero.title}, {hero.date} di {hero.city}. Mulai {rupiah(hero.price)}.</p>
                    <Link href={`/concerts/${hero.slug}`} className="mt-6 inline-block rounded-full bg-primary px-8 py-3 font-semibold text-paper">Beli tiket</Link>
                    <div className="mx-auto mt-10 flex max-w-[1000px] items-center justify-center gap-3">
                        {concerts.data.filter((c) => c.poster).slice(0, 5).map((c, i) => (
                            <Link key={c.slug} href={`/concerts/${c.slug}`} aria-label={c.title} className={`aspect-[4/5] w-52 min-w-0 ${i % 2 ? 'mt-10' : 'mb-10'}`}>
                                <img src={c.poster!} alt="" className="h-full w-full object-cover" />
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            <div id="cari" className="mx-auto max-w-[1200px] px-4 py-16 md:px-6">
                <h2 className="my-8 flex items-center gap-6 font-display text-2xl font-extrabold uppercase after:h-px after:flex-1 after:bg-line">Cari konser</h2>
                <fieldset className="mb-3 flex min-w-0 gap-2 overflow-x-auto p-1">
                    <legend className="sr-only">Kota</legend>
                    {cities.map((city) => (
                        <label key={city} className="shrink-0 cursor-pointer rounded-full border border-line px-5 py-2 text-sm font-semibold has-checked:border-primary has-checked:bg-primary has-checked:text-paper has-focus-visible:outline-2">
                            <input type="checkbox" className="sr-only" checked={selected.includes(city)}
                                onChange={(e) => apply({ cities: e.target.checked ? [...selected, city] : selected.filter((c) => c !== city) })} />
                            {city}
                        </label>
                    ))}
                </fieldset>
                <div className="mb-8 grid grid-cols-2 items-center gap-3 md:grid-cols-[1fr_1fr_1fr_auto]">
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
                    <select aria-label="Urutkan" value={filters.sort ?? 'date'} onChange={(e) => apply({ sort: e.target.value })} className={field}>
                        <option value="date">Jadwal terdekat</option>
                        <option value="cheap">Harga terendah</option>
                        <option value="expensive">Harga tertinggi</option>
                    </select>
                    <Link href="/" className="px-2 text-sm font-semibold text-primary">Reset ({concerts.total} konser)</Link>
                </div>

                <section className="flex flex-col gap-8">
                    {concerts.data.length === 0 ? (
                        <p className="rounded-[14px] border border-line p-8">Tidak ada konser yang cocok. Coba reset filter.</p>
                    ) : (
                        <div className="grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4">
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
            <section className="mx-auto max-w-[1200px] px-4 pb-16 md:px-6">
                <h2 className="mb-8 flex items-center gap-6 font-display text-2xl font-extrabold uppercase after:h-px after:flex-1 after:bg-line">Cara beli</h2>
                <ol className="grid gap-4 md:grid-cols-3">
                    {['Pilih konser dan kategori tiketmu.', 'Bayar dengan QRIS sebelum waktu reservasi habis.', 'Tunjukkan QR e-tiket di pintu masuk.'].map((step, i) => (
                        <li key={step} className="border-t-4 border-line bg-ink/5 p-6 first:border-primary">
                            <span className="font-display text-3xl font-extrabold text-primary">{i + 1}</span>
                            <p className="mt-2">{step}</p>
                        </li>
                    ))}
                </ol>
            </section>
        </PublicLayout>
    );
}