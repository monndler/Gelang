import { useForm } from '@inertiajs/react';
import AuthCard, { button } from '../../components/AuthCard';

export default function VerifyEmail({ email }: { email: string }) {
    const { post, processing } = useForm({});

    return (
        <AuthCard title="Verifikasi email">
            <p>Klik link yang dikirim ke <strong>{email}</strong> untuk mengaktifkan akun.</p>
            <button className={button} disabled={processing} onClick={() => post('/email/verification-notification')}>Kirim ulang email</button>
        </AuthCard>
    );
}
