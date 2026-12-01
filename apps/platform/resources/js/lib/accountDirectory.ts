import { CircleCheck, Clock3 } from '@lucide/vue';
import { internalAppointments } from '@/routes/agenda';

export function accountStatus(active: boolean) {
    return active
        ? { label: 'Activa', icon: CircleCheck, color: 'text-emerald-700' }
        : {
              label: 'Pendiente de activación',
              icon: Clock3,
              color: 'text-amber-700',
          };
}

export function appointmentLink(id: number, isProfessional: boolean) {
    return internalAppointments({
        query: {
            request: 1,
            [isProfessional ? 'professional_id' : 'client_id']: id,
        },
    });
}
