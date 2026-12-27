import { Head, Link, router, usePage, usePoll } from "@inertiajs/react";
import { useState } from "react";
import { button } from "../../components/AuthCard";
import SeatMap from "../../components/SeatMap";
import PublicLayout from "../../layouts/PublicLayout";
import { rupiah, type Seat } from "../../types/models";

interface Category {
    id: number;
    name: string;
    type: "seated" | "standing";
    price: number;
    remaining: number;
    seats: Seat[];
}
interface Props {
    concert: { slug: string; title: string };
    categories: Category[];
    initialSeats: number[];
    initialQuantities: Record<number, number>;
    max: number;
}

export default function Select({
    concert,
    categories,
    initialSeats,
    initialQuantities,
    max,
}: Props) {
    const { errors } = usePage().props;
    const [seatIds, setSeatIds] = useState<number[]>(initialSeats);
    const [quantities, setQuantities] =
        useState<Record<number, number>>(initialQuantities ?? {});
    const [processing, setProcessing] = useState(false);
    usePoll(5000, { only: ["categories"] });

    // Kursi yang keburu diambil orang lain otomatis keluar dari pilihan
    const seats = categories.flatMap((c) =>
        c.seats.map((s) => ({ ...s, price: c.price })),
    );
    const chosen = seats.filter(
        (s) => seatIds.includes(s.id) && s.status === "available",
    );
    const count =
        chosen.length + Object.values(quantities).reduce((a, b) => a + b, 0);
    const total =
        chosen.reduce((sum, s) => sum + s.price, 0) +
        categories.reduce(
            (sum, c) => sum + c.price * (quantities[c.id] ?? 0),
            0,
        );

    const submit = () =>
        router.post(
            `/concerts/${concert.slug}/tickets`,
            { seat_ids: chosen.map((s) => s.id), quantities },
            {
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                preserveScroll: true,
            },
        );

    return (
        <PublicLayout>
            <Head title={`Pilih tiket ${concert.title}`} />
            <div className="mx-auto flex max-w-3xl flex-col gap-4 px-4 py-8">
                <Link
                    href={`/concerts/${concert.slug}`}
                    className="text-sm font-semibold text-primary"
                >
                    Kembali ke {concert.title}
                </Link>
                <h1 className="font-display text-3xl font-bold">Pilih tiket</h1>
                <p className="text-sm text-muted">
                    {max > 0
                        ? `Kamu masih bisa membeli ${max} tiket untuk konser ini.`
                        : "Jatah 4 tiket kamu untuk konser ini sudah terpakai."}
                </p>
                {errors?.tickets && (
                    <p
                        role="alert"
                        className="text-sm font-semibold text-magenta"
                    >
                        {errors.tickets}
                    </p>
                )}

                {categories.map((c) => (
                    <section
                        key={c.id}
                        className="flex flex-col gap-3 rounded-[14px] border border-line bg-white p-5"
                    >
                        <div className="flex justify-between gap-3">
                            <h2 className="font-display text-xl font-bold">
                                {c.name}
                            </h2>
                            <p className="font-semibold">{rupiah(c.price)}</p>
                        </div>
                        {c.type === "seated" ? (
                            <SeatMap
                                seats={c.seats}
                                selected={chosen.map((s) => s.id)}
                                canSelect={(s) =>
                                    s.status === "available" &&
                                    (seatIds.includes(s.id) || count < max)
                                }
                                onToggle={(s) =>
                                    setSeatIds((old) =>
                                        old.includes(s.id)
                                            ? old.filter((id) => id !== s.id)
                                            : [...old, s.id],
                                    )
                                }
                            />
                        ) : (
                            <label className="flex items-center gap-3 text-sm">
                                Jumlah
                                <select
                                    value={quantities[c.id] ?? 0}
                                    onChange={(e) =>
                                        setQuantities({
                                            ...quantities,
                                            [c.id]: Number(e.target.value),
                                        })
                                    }
                                    className="h-11 rounded-md border border-line bg-white px-3"
                                >
                                    {Array.from(
                                        {
                                            length:
                                                Math.max(
                                                    0,
                                                    Math.min(
                                                        c.remaining,
                                                        max -
                                                            count +
                                                            (quantities[c.id] ??
                                                                0),
                                                    ),
                                                ) + 1,
                                        },
                                        (_, n) => (
                                            <option key={n} value={n}>
                                                {n}
                                            </option>
                                        ),
                                    )}
                                </select>
                                <span className="text-muted">
                                    {c.remaining > 0
                                        ? `sisa ${c.remaining}`
                                        : "habis"}
                                </span>
                            </label>
                        )}
                    </section>
                ))}

                <div className="sticky bottom-0 flex flex-wrap items-center justify-between gap-3 border-t border-line bg-paper py-4">
                    <p className="font-semibold">
                        {count} tiket, {rupiah(total)}
                    </p>
                    <button
                        type="button"
                        className={button}
                        disabled={count === 0 || processing}
                        onClick={submit}
                    >
                        Lanjut isi data
                    </button>
                </div>
            </div>
        </PublicLayout>
    );
}

