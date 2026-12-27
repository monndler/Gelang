import { Link, useForm } from '@inertiajs/react';
import AuthCard, { button, Field } from '../../components/AuthCard';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({ name: '', email: '', password: '', password_confirmation: '' });

    return (
        <AuthCard title="Daftar akun">
            <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); post('/register', { onError: () => reset('password', 'password_confirmation') }); }}>
                <Field label="Nama" value={data.name} onChange={(e) => setData('name', e.target.value)} error={errors.name} autoComplete="name" required />
                <Field label="Email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} error={errors.email} autoComplete="email" required />
                <Field label="Password (minimal 8 karakter)" type="password" value={data.password} onChange={(e) => setData('password', e.target.value)} error={errors.password} autoComplete="new-password" required />
                <Field label="Ulangi password" type="password" value={data.password_confirmation} onChange={(e) => setData('password_confirmation', e.target.value)} autoComplete="new-password" required />
                <button className={button} disabled={processing}>Daftar</button>
            </form>
            <p className="text-sm">Sudah punya akun? <Link href="/login" className="font-semibold text-primary">Masuk</Link></p>
        </AuthCard>
    );
}
