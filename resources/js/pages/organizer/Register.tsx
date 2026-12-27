import { useForm } from '@inertiajs/react';
import AuthCard, { button, Field } from '../../components/AuthCard';

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({ name: '', pic_name: '', contact_email: '', contact_phone: '', agree: false });

    return (
        <AuthCard title="Daftar penyelenggara">
            <form className="flex flex-col gap-4" onSubmit={(e) => { e.preventDefault(); post('/organizer/register'); }}>
                <Field label="Nama penyelenggara" value={data.name} onChange={(e) => setData('name', e.target.value)} error={errors.name} required />
                <Field label="Penanggung jawab" value={data.pic_name} onChange={(e) => setData('pic_name', e.target.value)} error={errors.pic_name} required />
                <Field label="Email panitia" type="email" value={data.contact_email} onChange={(e) => setData('contact_email', e.target.value)} error={errors.contact_email} required />
                <Field label="Nomor WhatsApp" type="tel" placeholder="081234567890" value={data.contact_phone} onChange={(e) => setData('contact_phone', e.target.value)} error={errors.contact_phone} required />
                <label className="flex gap-2 text-sm">
                    <input type="checkbox" checked={data.agree} onChange={(e) => setData('agree', e.target.checked)} required />
                    Saya setuju wajib mengembalikan uang pembeli jika konser dibatalkan atau refund disetujui.
                </label>
                {errors.agree && <p className="text-sm text-magenta">{errors.agree}</p>}
                <button className={button} disabled={processing}>Daftar</button>
            </form>
        </AuthCard>
    );
}
