import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

export default function PublicLayout({ children, search }: { children: ReactNode; search?: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-paper font-sans text-ink">
            <header className="sticky top-0 z-10 border-b border-line bg-white">
                <div className="mx-auto flex max-w-[1200px] flex-wrap items-center gap-4 px-4 py-3 md:px-6">
                    <Link href="/" className="font-display text-2xl font-bold">Gelang</Link>
                    <div className="order-last w-full md:order-none md:mx-auto md:max-w-md">{search}</div>
                </div>
            </header>
            <main className="flex-1">{children}</main>
            <footer className="border-t border-line bg-white px-4 py-6 text-center text-sm text-muted">
                Gelang: tiket konser resmi dengan QRIS
            </footer>
        </div>
    );
}
