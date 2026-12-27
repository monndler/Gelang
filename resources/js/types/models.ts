export interface ConcertCardData {
    slug: string;
    title: string;
    venue: string;
    city: string;
    date: string;
    price: number;
    poster: string | null;
    status: 'available' | 'low' | 'soldout';
}

export interface Paginated<T> {
    data: T[];
    total: number;
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface Filters {
    q?: string;
    cities?: string[];
    month?: string;
    price?: string;
    sort?: string;
}

export type SeatStatus = 'available' | 'held' | 'sold' | 'blocked';

export interface Seat {
    id: number;
    row_label: string;
    number: number;
    status: SeatStatus;
}

export const rupiah = (n: number) => 'Rp' + n.toLocaleString('id-ID');
