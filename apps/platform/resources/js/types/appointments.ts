import { describeMoment } from '@/lib/localDate';
import type { InterviewOutcome } from '@/types/intake';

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
    has_outstanding_balance?: boolean;
    can_pay_session?: boolean;
    attendance?: 'attended' | 'not_attended' | null;
    has_receipt: boolean;
    receipt_is_pdf: boolean;
    paypal_in_progress: boolean;
    canChangeAppointment?: boolean;
    canCancelAppointment?: boolean;
    paymentStatusForChange?: 'verified' | 'waived' | 'unverified';
    outsideChangeWindow?: boolean;
};

export type ProfessionalDashboardData = {
    name: string;
    availabilityConfigured: boolean;
    date: string;
    today: AppointmentEntry[];
    upcoming: AppointmentEntry[];
    toConclude: AppointmentEntry[];
    completedActivities: {
        patientId: number;
        name: string;
        completed: number;
        pending: number;
    }[];
};

export type AssistantDashboardData = {
    name: string;
    date: string;
    today: AppointmentEntry[];
    pendingPayments: AppointmentEntry[];
    expiringPackages: {
        id: number;
        patientId: number;
        patient: string;
        expiresOn: string;
        remaining: number;
    }[];
    pendingIntakes: {
        id: number;
        name: string;
        receivedAt: string | null;
        outcome: InterviewOutcome | null;
    }[];
};

export function isPaymentPending(status: string): boolean {
    return (
        status === 'held' ||
        status === 'registered' ||
        status === 'payment_pending'
    );
}

export function canPayAppointment(appointment: AppointmentEntry): boolean {
    return (
        appointment.attendance !== 'not_attended' &&
        (isPaymentPending(appointment.status) ||
            appointment.can_pay_session === true)
    );
}

export type CarePackageBalance = {
    id: number;
    sessions: number;
    reservedSessions: number;
    completedSessions: number;
    earned: string;
    credit: string;
    discountConfirmed: boolean | null;
    individualRate: string | null;
    price: string;
    paid: string;
    remaining: string;
    available: string;
    paypalEnabled: boolean;
    payments: {
        id: number;
        amount: string;
        bank: string | null;
        voucher: string | null;
        date: string | null;
        hasReceipt: boolean;
        isPdf: boolean;
        method: 'transfer' | 'paypal';
        processing: boolean;
        confirmed: boolean;
    }[];
};

export type PatientAccountBalance = {
    packages: CarePackageBalance[];
    total: string;
    sessions: { id: number; date: string; amount: string }[];
};

export function appointmentStatus(status: string): string {
    switch (status) {
        case 'held':
        case 'registered':
        case 'payment_pending':
            return 'Pendiente de pago';
        case 'expired':
            return 'Apartado vencido';
        case 'cancelled':
            return 'Cancelada';
        case 'confirmed':
            return 'Confirmada';
        default:
            return 'Registrada';
    }
}

export function professionalAppointmentStatus(status: string) {
    return status === 'held' || status === 'registered'
        ? 'Por confirmar'
        : appointmentStatus(status);
}

export function appointmentStatusLabel(status: string, hasTransfer?: boolean) {
    return hasTransfer && isPaymentPending(status)
        ? 'Comprobante en revisión'
        : appointmentStatus(status);
}

export function describeSessionTime(start: string, end: string) {
    return `${start.slice(11)} – ${end.slice(0, 10) === start.slice(0, 10) ? end.slice(11) : describeMoment(end)}`;
}
