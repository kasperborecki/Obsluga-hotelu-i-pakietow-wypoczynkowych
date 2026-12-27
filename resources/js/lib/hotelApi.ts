import { useHotelAuth } from '../stores/hotelAuth';

export interface Room {
    id: string;
    number: string;
    type: string;
    capacity: number;
    amenities: string[];
    pricePerNight: number;
    currency: string;
}

export interface HotelPackage {
    id: string;
    name: string;
    description: string;
    price: number;
    currency: string;
    durationDays: number;
    services: string[];
}

export interface Reservation {
    id: string;
    status: 'AKTYWNA' | 'ANULOWANA';
    roomId: string;
    checkIn: string;
    checkOut: string;
    guests: number;
    totalPrice: number;
    currency: string;
    packageId?: string | null;
    guest?: {
        firstName: string;
        lastName: string;
        email: string;
        phone: string;
    };
}

export class HotelApiError extends Error {
    constructor(
        message: string,
        public readonly status: number,
        public readonly code?: string,
    ) {
        super(message);
        this.name = 'HotelApiError';
    }
}

export async function hotelRequest<T>(
    path: string,
    options: RequestInit = {},
): Promise<T> {
    const auth = useHotelAuth();
    const headers = new Headers(options.headers);
    headers.set('Accept', 'application/json');
    if (options.body) {
        headers.set('Content-Type', 'application/json');
    }
    if (auth.token) {
        headers.set('Authorization', `Bearer ${auth.token}`);
    }

    let response: Response;
    try {
        response = await fetch(path, { ...options, headers });
    } catch {
        throw new HotelApiError(
            'Nie udało się połączyć z serwerem. Spróbuj ponownie.',
            0,
        );
    }

    const body = (await response.json().catch(() => ({}))) as {
        message?: string;
        error?: string;
    };
    if (!response.ok) {
        throw new HotelApiError(
            body.message || 'Wystąpił błąd. Spróbuj ponownie.',
            response.status,
            body.error,
        );
    }
    return body as T;
}

export async function downloadReservationConfirmation(id: string): Promise<void> {
    const auth = useHotelAuth();
    const headers = new Headers({ Accept: 'application/pdf' });
    if (auth.token) {
        headers.set('Authorization', `Bearer ${auth.token}`);
    }

    let response: Response;
    try {
        response = await fetch(
            `/api/v1/reservations/${encodeURIComponent(id)}/confirmation`,
            { headers },
        );
    } catch {
        throw new HotelApiError(
            'Nie udało się połączyć z serwerem. Spróbuj ponownie.',
            0,
        );
    }

    if (!response.ok) {
        const body = (await response.json().catch(() => ({}))) as {
            message?: string;
            error?: string;
        };
        throw new HotelApiError(
            body.message || 'Nie udało się pobrać potwierdzenia.',
            response.status,
            body.error,
        );
    }

    const url = URL.createObjectURL(await response.blob());
    const link = document.createElement('a');
    link.href = url;
    link.download = 'potwierdzenie-rezerwacji.pdf';
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 0);
}

export function formatPrice(value: number, currency = 'PLN'): string {
    return new Intl.NumberFormat('pl-PL', {
        style: 'currency',
        currency,
        maximumFractionDigits: 0,
    }).format(value);
}
