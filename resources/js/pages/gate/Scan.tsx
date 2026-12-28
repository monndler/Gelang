import { router, usePage } from '@inertiajs/react';
import QrScanner from 'qr-scanner';
import { useEffect, useRef, useState } from 'react';
import AuthCard, { button, Field } from '../../components/AuthCard';

interface Result { id: string; result: 'ok' | 'used' | 'refunded' | 'invalid'; holder?: string; detail?: string; at?: string }

const view = {
    ok: ['MASUK', 'bg-go text-white'],
    used: ['SUDAH DIPAKAI', 'bg-wristband text-ink'],
    refunded: ['SUDAH DI-REFUND', 'bg-magenta text-white'],
    invalid: ['TIDAK VALID', 'bg-magenta text-white'],
} as const;

export default function Scan({ concert, result }: { concert: { id: number; title: string }; result: Result | null }) {
    const { errors } = usePage().props;
    const video = useRef<HTMLVideoElement>(null);
    const busy = useRef(false);
    const last = useRef({ code: '', time: 0 });
    const [code, setCode] = useState('');
    const [cameraError, setCameraError] = useState('');

    const redeem = (value: string) => {
        if (busy.current || !value) return;
        busy.current = true;
        router.post(`/gate/concerts/${concert.id}/redeem`, { code: value },
            { preserveState: true, preserveScroll: true, onSuccess: () => setCode(''), onFinish: () => { busy.current = false; } });
    };

    useEffect(() => {
        const scanner = new QrScanner(video.current!, ({ data }) => {
            // QR yang sama di depan kamera tidak dikirim berulang-ulang
            if (data === last.current.code && Date.now() - last.current.time < 5000) return;
            last.current = { code: data, time: Date.now() };
            redeem(data);
        }, { returnDetailedScanResult: true, highlightScanRegion: true });
        scanner.start().catch(() => setCameraError('Kamera tidak bisa dipakai. Ketik kode tiket di bawah.'));
        return () => scanner.destroy();
    }, [concert.id]);

    return (
        <AuthCard title={concert.title}>
            {result && (
                <div key={result.id} role="status" className={`rounded-[14px] p-5 text-center ${view[result.result][1]}`}>
                    <p className="font-display text-3xl font-bold">{view[result.result][0]}</p>
                    {result.holder && <p className="font-semibold">{result.holder}</p>}
                    {result.detail && <p>{result.detail}</p>}
                    {result.at && <p>Dipakai pukul {result.at}</p>}
                </div>
            )}
            <video ref={video} className="w-full rounded-[14px] bg-ink" muted playsInline />
            {cameraError && <p className="text-sm text-magenta">{cameraError}</p>}
            <form className="flex flex-col gap-3" onSubmit={(e) => { e.preventDefault(); redeem(code); }}>
                <Field label="Kode tiket" placeholder="K7P4-9QXM" value={code} onChange={(e) => setCode(e.target.value)} error={errors?.code} />
                <button className={button}>Tukar kode</button>
            </form>
        </AuthCard>
    );
}
