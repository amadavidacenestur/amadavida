import { Check, Clock3 } from '@lucide/vue';
import { internalAppointments } from '@/routes/agenda';

export function accountStatus(active: boolean) {
    return active
        ? { label: 'Activa', icon: Check, color: 'text-emerald-700' }
        : {
              label: 'Pendiente de activación',
              icon: Clock3,
              color: 'text-amber-700',
          };
}

export type BookingSource =
    | { from: 'patient' | 'patients' | 'client' | 'professional' }
    | { from: 'appointment'; previous_appointment_id: number };

export function appointmentLink(
    id: number,
    isProfessional: boolean,
    source?: BookingSource,
) {
    return internalAppointments({
        query: {
            request: 1,
            ...source,
            [isProfessional ? 'professional_id' : 'client_id']: id,
        },
    });
}
