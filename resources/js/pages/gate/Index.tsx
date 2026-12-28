import { Link } from '@inertiajs/react';
import AuthCard from '../../components/AuthCard';

export default function Index({ concerts }: { concerts: { id: number; title: string }[] }) {
    return (
        <AuthCard title="Gate">
            {concerts.length === 0 && <p>Belum ada konser yang ditugaskan ke akun ini.</p>}
            {concerts.map((c) => (
                <Link key={c.id} href={`/gate/concerts/${c.id}`} className="rounded-[14px] border border-line bg-white p-4 font-semibold text-primary">{c.title}</Link>
            ))}
        </AuthCard>
    );
}
