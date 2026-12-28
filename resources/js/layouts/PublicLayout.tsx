import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

export default function PublicLayout({ children, search }: { children: ReactNode; search?: ReactNode }) {
    const { auth, canScan } = usePage<{ canScan?: boolean; auth: { user: { name: string; is_super_admin: boolean } | null } }>().props;

    return (
        <div className="flex min-h-screen flex-col bg-paper font-sans text-ink">
            <header className="sticky top-0 z-10 border-b border-line bg-paper text-ink">
                <div className="mx-auto flex max-w-[1200px] flex-wrap items-center gap-4 px-4 py-3 md:px-6">
                    <Link href="/" className="font-display text-2xl font-extrabold italic">Gelang.</Link>
                    <div className="order-last w-full text-ink md:order-none md:mx-auto md:max-w-md">{search}</div>
                    <nav className="ml-auto flex flex-wrap items-center gap-4 text-sm font-semibold md:ml-0">
                        {auth.user ? (
                            <>
                                {auth.user.is_super_admin && <Link href="/admin/organizers">Admin</Link>}
                                <Link href="/tickets">Tiket kamu</Link>
                                {canScan && <Link href="/gate">Gate</Link>}
                                <Link href="/organizer">Penyelenggara</Link>
                                <span className="max-w-32 truncate">{auth.user.name}</span>
                                <Link href="/logout" method="post" as="button" className="text-primary">Keluar</Link>
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="text-primary">Masuk</Link>
                                <Link href="/register" className="rounded-full border border-ink px-4 py-2">Daftar</Link>
                            </>
                        )}
                    </nav>
                </div>
            </header>
            <main className="flex-1">{children}</main>
            <footer className="border-t border-line px-4 py-10 text-center text-sm text-muted">
                Gelang: tiket konser resmi dengan QRIS
            </footer>
        </div>
    );
}