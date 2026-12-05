import { describeCompactDate } from '@/lib/localDate';

type ConsentStatus = {
    submittedAt: string | null;
    reviewedAt: string | null;
};

const statusStyles = {
    Revisado: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    Entregado: 'border-sky-200 bg-sky-50 text-sky-800',
    'Pendiente de entrega': 'border-amber-200 bg-amber-50 text-amber-800',
};

export function consentStatus(consent: ConsentStatus) {
    return consent.reviewedAt
        ? 'Revisado'
        : consent.submittedAt
          ? 'Entregado'
          : 'Pendiente de entrega';
}

export function consentStatusClass(consent: ConsentStatus) {
    return statusStyles[consentStatus(consent)];
}

const quitoDay = new Intl.DateTimeFormat('sv-SE', {
    dateStyle: 'short',
    timeZone: 'America/Guayaquil',
});
const quitoTime = new Intl.DateTimeFormat('es-EC', {
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
    timeZone: 'America/Guayaquil',
});

export function describeConsentTimestamp(timestamp: string) {
    const date = new Date(timestamp);
    return {
        day: describeCompactDate(quitoDay.format(date)),
        time: quitoTime.format(date),
    };
}
