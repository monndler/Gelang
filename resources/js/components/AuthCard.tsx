import { Head, usePage } from '@inertiajs/react';
import type { InputHTMLAttributes, ReactNode } from 'react';
import PublicLayout from '../layouts/PublicLayout';

export const button = 'h-11 rounded-md bg-primary px-6 font-semibold text-white disabled:opacity-50';

export default function AuthCard({ title, children }: { title: string; children: ReactNode }) {
    const { status } = usePage<{ status?: string }>().props;

    return (
        <PublicLayout>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-md flex-col gap-4 px-4 py-10">
                <h1 className="font-display text-3xl font-bold">{title}</h1>
                {status && <p role="status" className="rounded-md border border-go bg-white p-3 text-sm text-go">{status}</p>}
                {children}
            </div>
        </PublicLayout>
    );
}

export function Field({ label, error, ...input }: InputHTMLAttributes<HTMLInputElement> & { label: string; error?: string }) {
    return (
        <label className="flex flex-col gap-1 text-sm font-semibold">
            {label}
            <input {...input} className="h-11 rounded-md border border-line bg-white px-3 font-normal" />
            {error && <span className="font-normal text-magenta">{error}</span>}
        </label>
    );
}
