export type IntakeInterview = {
    id: number;
    status: string;
    client_id: number | null;
    receipt: { has_receipt: boolean; is_pdf: boolean } | null;
};

export function intakeStatus(interview: IntakeInterview | null) {
    if (interview?.status === 'confirmed') return 'Agendado';
    if (interview) return 'Pendiente de pago';
    return 'Sin gestionar';
}
