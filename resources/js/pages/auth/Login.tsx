import { Link, useForm } from '@inertiajs/react';
import AuthCard, { button, Field } from '../../components/AuthCard';

export default function Login() {
    const { data, setData, post, processing, errors, reset } = useForm({ email: '', password: '', remember: false });

    return (
        <AuthCard title="Masuk">
            <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); post('/login', { onError: () => reset('password') }); }}>
                <Field label="Email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} error={errors.email} autoComplete="email" required />
                <Field label="Password" type="password" value={data.password} onChange={(e) => setData('password', e.target.value)} error={errors.password} autoComplete="current-password" required />
                <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={data.remember} onChange={(e) => setData('remember', e.target.checked)} />
                    Ingat saya
                </label>
                <button className={button} disabled={processing}>Masuk</button>
            </form>
            <p className="text-sm"><Link href="/forgot-password" className="font-semibold text-primary">Lupa password?</Link></p>
            <p className="text-sm">Belum punya akun? <Link href="/register" className="font-semibold text-primary">Daftar</Link></p>
        </AuthCard>
    );
}
