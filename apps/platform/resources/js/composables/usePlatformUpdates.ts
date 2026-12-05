import { router, usePage, usePoll } from '@inertiajs/vue3';
import { onMounted, onUnmounted, readonly, ref } from 'vue';

const calendarRevision = ref(0);
export const platformCalendarRevision = readonly(calendarRevision);

const liveProps: Record<string, string[]> = {
    Dashboard: [
        'assistantDashboard',
        'professionalDashboard',
        'clientDashboard',
    ],
    Consents: ['consents'],
    ConsentDetails: ['consent', 'current', 'history'],
    IntakeRequests: ['requests'],
    IntakeRequestDetails: [
        'intake',
        'interview',
        'last_no_show',
        'referral_name',
    ],
    Appointments: ['appointments', 'slots', 'availableDays'],
    AppointmentDetails: [
        'appointment',
        'paypal',
        'interviewConclusion',
        'canConcludeInterview',
        'canChangeAppointment',
        'reschedulingHistory',
        'canCancelAppointment',
        'paymentStatusForChange',
        'outsideChangeWindow',
        'referralOptions',
    ],
    AccountDetails: ['account'],
    AccountDirectory: ['accounts'],
    Notifications: ['notifications'],
};

export function usePlatformUpdates() {
    const page = usePage();
    let refreshTimer: number | undefined;
    let audio: AudioContext | undefined;

    function reloadOptions() {
        const component = page.component;
        return {
            only: ['unreadNotificationCount', ...(liveProps[component] ?? [])],
            preserveErrors: true,
            onSuccess: () => {
                if (
                    component === 'Availability' &&
                    page.component === component
                ) {
                    calendarRevision.value++;
                }
            },
        };
    }

    usePoll(30_000, reloadOptions);

    function unlockAudio() {
        if (!window.AudioContext) return;
        audio ??= new AudioContext();
        if (audio.state === 'suspended')
            void audio.resume().catch(() => undefined);
    }

    function playChime() {
        if (
            audio?.state !== 'running' ||
            document.visibilityState !== 'visible'
        )
            return false;

        const start = audio.currentTime;
        for (const [index, frequency] of [660, 880].entries()) {
            const note = audio.createOscillator();
            const volume = audio.createGain();
            const at = start + index * 0.09;
            note.frequency.value = frequency;
            volume.gain.setValueAtTime(0.001, at);
            volume.gain.exponentialRampToValueAtTime(0.12, at + 0.02);
            volume.gain.exponentialRampToValueAtTime(0.001, at + 0.16);
            note.connect(volume).connect(audio.destination);
            note.start(at);
            note.stop(at + 0.17);
        }
        return true;
    }

    function receivePush(message: MessageEvent) {
        if (
            message.data?.type !== 'platform-update' ||
            message.data.recipient !== page.props.auth.user?.id
        )
            return;

        const played = message.data.playSound && playChime();
        message.ports[0]?.postMessage({ played });
        window.clearTimeout(refreshTimer);
        refreshTimer = window.setTimeout(
            () => router.reload(reloadOptions()),
            250,
        );
    }

    onMounted(() => {
        if (!('serviceWorker' in navigator)) return;
        navigator.serviceWorker.addEventListener('message', receivePush);
        window.addEventListener('pointerdown', unlockAudio, { passive: true });
        window.addEventListener('keydown', unlockAudio);
    });

    onUnmounted(() => {
        navigator.serviceWorker?.removeEventListener('message', receivePush);
        window.removeEventListener('pointerdown', unlockAudio);
        window.removeEventListener('keydown', unlockAudio);
        window.clearTimeout(refreshTimer);
        if (audio) void audio.close().catch(() => undefined);
    });
}
