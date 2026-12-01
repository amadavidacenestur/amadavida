export type AppointmentEntry = {
    id: number;
    name: string;
    professional_name: string | null;
    starts_at: string;
    ends_at: string;
    held_until: string | null;
    status: string;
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
