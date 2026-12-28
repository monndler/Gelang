import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AuthCard, { button, Field } from '../../components/AuthCard';

interface Person { id: number; name: string; email: string; concertIds: number[] }
interface Concert { id: number; title: string }

export default function Staff({ staff, concerts }: { staff: Person[]; concerts: Concert[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({ name: '', email: '' });

    return (
        <AuthCard title="Petugas gate">
            <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); post('/organizer/staff', { onSuccess: () => reset() }); }}>
                <Field label="Nama" value={data.name} onChange={(e) => setData('name', e.target.value)} error={errors.name} required />
                <Field label="Email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} error={errors.email} required />
                <button className={button} disabled={processing}>Undang petugas</button>
            </form>
            {staff.map((person) => <Row key={person.id} person={person} concerts={concerts} />)}
        </AuthCard>
    );
}

function Row({ person, concerts }: { person: Person; concerts: Concert[] }) {
    const [ids, setIds] = useState(person.concertIds);
    const url = `/organizer/staff/${person.id}`;

    return (
        <section className="flex flex-col gap-2 rounded-[14px] border border-line bg-white p-4 text-sm">
            <p className="font-semibold">{person.name} ({person.email})</p>
            {concerts.map((c) => (
                <label key={c.id} className="flex items-center gap-2">
                    <input type="checkbox" checked={ids.includes(c.id)}
                        onChange={(e) => setIds(e.target.checked ? [...ids, c.id] : ids.filter((id) => id !== c.id))} />
                    {c.title}
                </label>
            ))}
            <div className="flex gap-4 font-semibold">
                <button type="button" className="text-primary" onClick={() => router.put(url, { concert_ids: ids }, { preserveScroll: true })}>Simpan tugas</button>
                <button type="button" className="text-magenta" onClick={() => confirm(`Hapus ${person.name}?`) && router.delete(url)}>Hapus</button>
            </div>
        </section>
    );
}
