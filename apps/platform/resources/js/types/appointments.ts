import { describeMoment } from '@/lib/localDate';

export type AppointmentEntry = {
    id: number;
    name: string;
    professional_name: string | null;
    is_initial_interview: boolean;
    starts_at: string;
    ends_at: string;
    held_until: string | null;
    status: string;
    has_transfer: boolean;
    has_receipt: boolean;
    receipt_is_pdf: boolean;
    paypal_in_progress: boolean;
};

export function isPaymentPending(status: string): boolean {
    return status === 'held' || status === 'registered';
}

export function appointmentStatus(status: string): string {
    switch (status) {
        case 'held':
        case 'registered':
            return 'Pendiente de pago';
        case 'expired':
            return 'Apartado vencido';
        case 'confirmed':
            return 'Confirmada';
        default:
            return 'Registrada';
    }
}

export function appointmentStatusLabel(status: string, hasTransfer?: boolean) {
    return hasTransfer && isPaymentPending(status)
        ? 'Comprobante en revisión'
        : appointmentStatus(status);
}

export function describeSessionTime(start: string, end: string) {
    return `${start.slice(11)} – ${end.slice(0, 10) === start.slice(0, 10) ? end.slice(11) : describeMoment(end)}`;
}
