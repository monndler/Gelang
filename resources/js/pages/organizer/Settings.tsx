import { useForm } from '@inertiajs/react';
import AuthCard, { button, Field } from '../../components/AuthCard';

interface Props {
    organizer: { name: string; pic_name: string; contact_email: string; contact_phone: string };
    hasServerKey: boolean;
    hasSignatureKey: boolean;
}

export default function Settings({ organizer, hasServerKey, hasSignatureKey }: Props) {
    const { data, setData, put, processing, errors, reset } = useForm({
        pic_name: organizer.pic_name,
        contact_email: organizer.contact_email,
        contact_phone: organizer.contact_phone,
        midtrans_server_key: '',
        midtrans_signature_key: '',
    });

    return (
        <AuthCard title={`Pengaturan ${organizer.name}`}>
            <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); put('/organizer/settings', { onSuccess: () => reset('midtrans_server_key', 'midtrans_signature_key') }); }}>
                <Field label="Penanggung jawab" value={data.pic_name} onChange={(e) => setData('pic_name', e.target.value)} error={errors.pic_name} required />
                <Field label="Email panitia" type="email" value={data.contact_email} onChange={(e) => setData('contact_email', e.target.value)} error={errors.contact_email} required />
                <Field label="Nomor WhatsApp" type="tel" value={data.contact_phone} onChange={(e) => setData('contact_phone', e.target.value)} error={errors.contact_phone} required />
                <Field label="Server Key Midtrans" type="password" autoComplete="off" placeholder={hasServerKey ? 'Sudah diisi. Kosongkan jika tidak diganti' : 'Belum diisi'}
                    value={data.midtrans_server_key} onChange={(e) => setData('midtrans_server_key', e.target.value)} error={errors.midtrans_server_key} />
                <Field label="Signature Secret Key Midtrans (untuk webhook)" type="password" autoComplete="off" placeholder={hasSignatureKey ? 'Sudah diisi. Kosongkan jika tidak diganti' : 'Belum diisi'}
                    value={data.midtrans_signature_key} onChange={(e) => setData('midtrans_signature_key', e.target.value)} error={errors.midtrans_signature_key} />
                <button className={button} disabled={processing}>Simpan</button>
            </form>
        </AuthCard>
    );
}
