export const interviewOutcomes = {
    continue: 'Continuar la atención',
    refer: 'Derivar a otro profesional',
    close: 'Cerrar la solicitud',
    no_show: 'No asistió',
} as const;

export type InterviewOutcome = keyof typeof interviewOutcomes;

export type IntakeInterview = {
    id: number;
    status: string;
    client_id: number | null;
    outcome: InterviewOutcome | null;
    receipt: { has_receipt: boolean; is_pdf: boolean } | null;
};

export const intakeStatuses = [
    'Sin gestionar',
    'Pendiente de pago',
    'Agendado',
    'Derivado',
    'Descartada',
] as const;

export function intakeStatus(
    interview: IntakeInterview | null,
    discarded = false,
) {
    if (discarded) return 'Descartada';
    if (interview?.outcome === 'refer') return 'Derivado';
    if (interview?.status === 'confirmed') return 'Agendado';
    if (interview) return 'Pendiente de pago';
    return 'Sin gestionar';
}

export function canCreateIntakeClient(
    interview: IntakeInterview | null,
    discarded: boolean,
) {
    return (
        !discarded &&
        interview?.status === 'confirmed' &&
        !interview.client_id &&
        (interview.outcome === 'continue' || interview.outcome === 'refer')
    );
}
