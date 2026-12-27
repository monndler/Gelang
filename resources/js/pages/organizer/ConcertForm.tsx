import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Field, button } from '../../components/AuthCard';
import PublicLayout from '../../layouts/PublicLayout';

interface Concert {
    id: number;
    status: 'draft' | 'published' | 'cancelled';
    title: string; artist: string; description: string | null; terms: string | null; lineup: string;
    poster: string | null;
    venue_name: string; venue_address: string; city: string; timezone: string;
    latitude: string | null; longitude: string | null;
    doors_open_at: string; starts_at: string; sales_start_at: string; sales_end_at: string;
}

interface Category { id: number; name: string; type: 'seated' | 'standing'; price: number; quota: number; rows: number | null; per_row: number | null }

const box = 'flex flex-col gap-4 rounded-[14px] border border-line bg-white p-5';

export default function ConcertForm({ concert, categories }: { concert: Concert | null; categories: Category[] }) {
    const { status, errors: pageErrors } = usePage<{ status?: string }>().props;
    const { data, setData, post, transform, processing, errors } = useForm({
        title: concert?.title ?? '', artist: concert?.artist ?? '',
        description: concert?.description ?? '', terms: concert?.terms ?? '', lineup: concert?.lineup ?? '',
        venue_name: concert?.venue_name ?? '', venue_address: concert?.venue_address ?? '', city: concert?.city ?? '',
        timezone: concert?.timezone ?? 'Asia/Jakarta',
        latitude: concert?.latitude ?? '', longitude: concert?.longitude ?? '',
        doors_open_at: concert?.doors_open_at ?? '', starts_at: concert?.starts_at ?? '',
        sales_start_at: concert?.sales_start_at ?? '', sales_end_at: concert?.sales_end_at ?? '',
        poster: null as File | null,
    });
    const locked = concert?.status === 'cancelled';
    const url = `/organizer/concerts/${concert?.id}`;

    const input = (key: Exclude<keyof typeof data, 'poster'>, label: string, type = 'text', required = true) => (
        <Field label={label} type={type} required={required} value={data[key]} onChange={(e) => setData(key, e.target.value)} error={errors[key]} />
    );
    const area = (key: 'description' | 'terms' | 'lineup', label: string) => (
        <label className="flex flex-col gap-1 text-sm font-semibold">
            {label}
            <textarea rows={4} value={data[key]} onChange={(e) => setData(key, e.target.value)} className="rounded-md border border-line bg-white p-3 font-normal" />
            {errors[key] && <span className="font-normal text-magenta">{errors[key]}</span>}
        </label>
    );

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        // Upload file harus lewat POST, jadi PUT dikirim sebagai _method
        transform((d) => (concert ? { ...d, _method: 'put' } : d));
        post(concert ? url : '/organizer/concerts');
    };

    return (
        <PublicLayout>
            <Head title={concert ? concert.title : 'Tambah konser'} />
            <div className="mx-auto flex max-w-2xl flex-col gap-4 px-4 py-8">
                <Link href="/organizer/concerts" className="text-sm font-semibold text-primary">Kembali ke konser saya</Link>
                <h1 className="font-display text-3xl font-bold">{concert ? concert.title : 'Tambah konser'}</h1>
                {status && <p role="status" className="text-sm font-semibold text-go">{status}</p>}
                {Object.values(pageErrors ?? {}).length > 0 && (
                    <ul role="alert" className="text-sm text-magenta">
                        {Object.values(pageErrors ?? {}).map((m) => <li key={String(m)}>{String(m)}</li>)}
                    </ul>
                )}

                <form onSubmit={submit}>
                    <fieldset disabled={locked} className={box}>
                        {input('title', 'Judul konser')}
                        {input('artist', 'Artis')}
                        {area('description', 'Deskripsi')}
                        {area('lineup', 'Lineup (satu nama per baris)')}
                        {area('terms', 'Syarat dan ketentuan')}
                        {input('venue_name', 'Nama venue')}
                        {input('venue_address', 'Alamat venue')}
                        {input('city', 'Kota')}
                        <label className="flex flex-col gap-1 text-sm font-semibold">
                            Zona waktu venue
                            <select value={data.timezone} onChange={(e) => setData('timezone', e.target.value)} className="h-11 rounded-md border border-line bg-white px-3 font-normal">
                                <option value="Asia/Jakarta">WIB</option>
                                <option value="Asia/Makassar">WITA</option>
                                <option value="Asia/Jayapura">WIT</option>
                            </select>
                        </label>
                        {input('latitude', 'Latitude (opsional)', 'text', false)}
                        {input('longitude', 'Longitude (opsional)', 'text', false)}
                        {input('doors_open_at', 'Pintu dibuka', 'datetime-local')}
                        {input('starts_at', 'Konser mulai', 'datetime-local')}
                        {input('sales_start_at', 'Penjualan dibuka', 'datetime-local')}
                        {input('sales_end_at', 'Penjualan ditutup', 'datetime-local')}
                        {concert?.poster && <img src={concert.poster} alt="Poster saat ini" className="w-40 rounded-md" />}
                        <label className="flex flex-col gap-1 text-sm font-semibold">
                            Poster (JPG, PNG, atau WebP, maks. 2 MB)
                            <input type="file" accept="image/jpeg,image/png,image/webp" onChange={(e) => setData('poster', e.target.files?.[0] ?? null)} className="font-normal" />
                            {errors.poster && <span className="font-normal text-magenta">{errors.poster}</span>}
                        </label>
                        {!locked && <button className={button} disabled={processing}>{concert ? 'Simpan konser' : 'Simpan draf'}</button>}
                    </fieldset>
                </form>

                {concert && (
                    <>
                        <section className={box}>
                            <h2 className="font-display text-xl font-bold">Kategori tiket</h2>
                            {categories.map((c) => <CategoryRow key={c.id} base={url} category={c} locked={locked} />)}
                            {!locked && <CategoryRow key={`new-${categories.length}`} base={url} locked={false} />}
                        </section>

                        <div className="flex flex-wrap gap-4 text-sm font-semibold">
                            {concert.status === 'draft' && (
                                <>
                                    <button type="button" className={button} onClick={() => router.post(`${url}/publish`)}>Terbitkan</button>
                                    <button type="button" className="text-magenta" onClick={() => confirm('Hapus draf ini?') && router.delete(url)}>Hapus draf</button>
                                </>
                            )}
                            {concert.status === 'published' && (
                                <button type="button" className="text-magenta" onClick={() => confirm('Batalkan konser? Tindakan ini tidak bisa diurungkan.') && router.post(`${url}/cancel`)}>
                                    Batalkan konser
                                </button>
                            )}
                            {locked && <p>Konser ini sudah dibatalkan.</p>}
                        </div>
                    </>
                )}
            </div>
        </PublicLayout>
    );
}

function CategoryRow({ base, category, locked }: { base: string; category?: Category; locked: boolean }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: category?.name ?? '', price: String(category?.price ?? ''), quota: String(category?.quota ?? ''),
        type: category?.type ?? 'standing', rows: String(category?.rows ?? ''), per_row: String(category?.per_row ?? ''),
    });
    const seated = data.type === 'seated';

    return (
        <form className="flex flex-col gap-2 border-t border-line pt-4" onSubmit={(e) => {
            e.preventDefault();
            category ? put(`${base}/categories/${category.id}`, { preserveScroll: true }) : post(`${base}/categories`, { preserveScroll: true });
        }}>
            <fieldset disabled={locked} className="grid gap-3 sm:grid-cols-3">
                <Field label="Nama kategori" value={data.name} onChange={(e) => setData('name', e.target.value)} error={errors.name} required />
                <Field label="Harga (Rp)" type="number" min={1000} value={data.price} onChange={(e) => setData('price', e.target.value)} error={errors.price} required />
                {!category && (
                    <label className="flex flex-col gap-1 text-sm font-semibold">
                        Jenis
                        <select value={data.type} onChange={(e) => setData('type', e.target.value as Category['type'])} className="h-11 rounded-md border border-line bg-white px-3 font-normal">
                            <option value="standing">Berdiri</option>
                            <option value="seated">Berkursi</option>
                        </select>
                    </label>
                )}
                {seated ? (
                    <>
                        <Field label="Jumlah baris (maks. 26)" type="number" min={1} max={26} value={data.rows} onChange={(e) => setData('rows', e.target.value)} error={errors.rows} required />
                        <Field label="Kursi per baris (maks. 20)" type="number" min={1} max={20} value={data.per_row} onChange={(e) => setData('per_row', e.target.value)} error={errors.per_row} required />
                    </>
                ) : (
                    <Field label="Kuota" type="number" min={1} value={data.quota} onChange={(e) => setData('quota', e.target.value)} error={errors.quota} required />
                )}
            </fieldset>
            {!locked && (
                <div className="flex gap-4 text-sm font-semibold">
                    <button disabled={processing} className="text-primary">{category ? 'Simpan kategori' : 'Tambah kategori'}</button>
                    {category?.type === 'seated' && (
                        <Link href={`${base}/categories/${category.id}/seats`} className="text-primary">Atur denah ({category.quota} kursi)</Link>
                    )}
                    {category && (
                        <button type="button" className="text-magenta" onClick={() => confirm(`Hapus kategori ${category.name}?`) && router.delete(`${base}/categories/${category.id}`, { preserveScroll: true })}>
                            Hapus
                        </button>
                    )}
                </div>
            )}
        </form>
    );
}
