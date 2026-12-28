import { Link } from '@inertiajs/react';
import AuthCard from '../../components/AuthCard';

const text = {
    pending: 'Menunggu persetujuan admin. Sambil menunggu, lengkapi pengaturan dan buat draf konser.',
    active: 'Akun penyelenggara aktif.',
    disabled: 'Akun penyelenggara dinonaktifkan. Konsernya tidak tampil di katalog.',
};

export default function Status({ organizer }: { organizer: { name: string; status: keyof typeof text } }) {
    return (
        <AuthCard title={organizer.name}>
            <p>{text[organizer.status]}</p>
            {organizer.status !== 'disabled' && (
                <>
                    <Link href="/organizer/concerts" className="font-semibold text-primary">Kelola konser</Link>
                    <Link href="/organizer/summary" className="font-semibold text-primary">Ringkasan penjualan</Link>
                    <Link href="/organizer/orders" className="font-semibold text-primary">Pesanan dan refund</Link>
                    <Link href="/organizer/staff" className="font-semibold text-primary">Petugas gate</Link>
                    <Link href="/organizer/settings" className="font-semibold text-primary">Buka pengaturan</Link>
                </>
            )}
        </AuthCard>
    );
}
