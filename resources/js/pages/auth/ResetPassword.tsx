import { useForm } from '@inertiajs/react';
import AuthCard, { button, Field } from '../../components/AuthCard';

export default function ResetPassword({ token, email }: { token: string; email: string }) {
    const { data, setData, post, processing, errors } = useForm({ token, email, password: '', password_confirmation: '' });

    return (
        <AuthCard title="Buat password baru">
            <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); post('/reset-password'); }}>
                <Field label="Email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} error={errors.email} required />
                <Field label="Password baru" type="password" value={data.password} onChange={(e) => setData('password', e.target.value)} error={errors.password} autoComplete="new-password" required />
                <Field label="Ulangi password baru" type="password" value={data.password_confirmation} onChange={(e) => setData('password_confirmation', e.target.value)} autoComplete="new-password" required />
                <button className={button} disabled={processing}>Simpan password</button>
            </form>
        </AuthCard>
    );
}
