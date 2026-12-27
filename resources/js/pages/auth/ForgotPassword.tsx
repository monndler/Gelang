import { useForm } from '@inertiajs/react';
import AuthCard, { button, Field } from '../../components/AuthCard';

export default function ForgotPassword() {
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    return (
        <AuthCard title="Lupa password">
            <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); post('/forgot-password'); }}>
                <Field label="Email" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} error={errors.email} autoComplete="email" required />
                <button className={button} disabled={processing}>Kirim link reset</button>
            </form>
        </AuthCard>
    );
}
