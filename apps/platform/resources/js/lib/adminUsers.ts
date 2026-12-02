import type { User } from '@/types';

export const accountRoles: Record<User['role'], string> = {
    administrator: 'Administrador',
    assistant: 'Asistente',
    professional: 'Profesional',
    applicant: 'Cliente',
};

export type AdminUser = Pick<User, 'id' | 'name' | 'email' | 'role'> & {
    active: boolean;
    lastLoginAt: string | null;
    twoFactor: boolean;
    passkeyCount: number;
};

const loginDateTime = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'America/Guayaquil',
});

export function formatLastLogin(timestamp: string | null) {
    return timestamp
        ? loginDateTime.format(new Date(timestamp))
        : 'Sin registro';
}
