import { useState } from 'react';
import type { Seat, SeatStatus } from '../types/models';

const color: Record<SeatStatus, string> = {
    available: 'bg-white border-ink',
    held: 'bg-wristband border-wristband',
    sold: 'bg-magenta border-magenta text-white',
    blocked: 'bg-line border-line text-muted',
};
const label: Record<SeatStatus, string> = { available: 'Tersedia', held: 'Ditahan', sold: 'Terjual', blocked: 'Diblokir' };

interface Props {
    seats: Seat[];
    selected: number[];
    onToggle: (seat: Seat) => void;
    canSelect: (seat: Seat) => boolean;
}

export default function SeatMap({ seats, selected, onToggle, canSelect }: Props) {
    const [size, setSize] = useState(32);
    const rows = [...new Set(seats.map((s) => s.row_label))];

    return (
        <div className="flex flex-col gap-3">
            <div className="flex flex-wrap items-center gap-3 text-xs">
                {(Object.keys(label) as SeatStatus[]).map((s) => (
                    <span key={s} className="flex items-center gap-1"><span className={`size-4 rounded border ${color[s]}`} />{label[s]}</span>
                ))}
                <span className="ml-auto flex gap-2 text-base font-semibold">
                    <button type="button" aria-label="Perkecil denah" onClick={() => setSize(Math.max(24, size - 8))} className="size-9 rounded-md border border-line">−</button>
                    <button type="button" aria-label="Perbesar denah" onClick={() => setSize(Math.min(56, size + 8))} className="size-9 rounded-md border border-line">+</button>
                </span>
            </div>
            {/* Area ini bisa digeser kalau denah lebih lebar dari layar */}
            <div className="overflow-auto pb-2">
                <div className="mx-auto flex w-max flex-col gap-1">
                    <p className="mb-3 rounded bg-ink py-1 text-center text-xs text-white">Panggung</p>
                    {rows.map((row) => (
                        <div key={row} className="flex items-center gap-1">
                            <span className="w-5 text-xs font-semibold">{row}</span>
                            {seats.filter((s) => s.row_label === row).map((s) => (
                                <button key={s.id} type="button" disabled={!canSelect(s)} onClick={() => onToggle(s)}
                                    aria-pressed={selected.includes(s.id)} aria-label={`Kursi ${row}${s.number}, ${label[s.status]}`}
                                    style={{ width: size, height: size }}
                                    className={`shrink-0 rounded border text-xs ${selected.includes(s.id) ? 'border-primary bg-primary text-white' : color[s.status]}`}>
                                    {s.number}
                                </button>
                            ))}
                        </div>
                    ))}
                </div>
            </div>
        </div>
    );
}
