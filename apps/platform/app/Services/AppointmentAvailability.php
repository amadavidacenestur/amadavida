<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\CalendarBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AppointmentAvailability
{
    public const string TIMEZONE = 'America/Guayaquil';

    public const string LOCAL_FORMAT = 'Y-m-d\TH:i';

    public const int BOOKING_NOTICE_HOURS = 48;

    public const int HOLD_HOURS = 12;

    /** @return array<string, int> */
    public function monthDays(User $professional, CarbonImmutable $month, bool $publicBooking = true, ?Appointment $rescheduling = null, ?CarbonImmutable $notBefore = null): array
    {
        $start = $month->startOfMonth();
        $end = $start->addMonth();
        $buffer = $professional->availability_schedule['settings']['buffer_minutes'] ?? 0;
        $existing = $this->blockingAppointments($professional, $start->utc(), $end->utc(), $buffer, $rescheduling?->id);
        $blocks = $this->calendarBlocks($professional, $start->utc(), $end->utc());
        $clientAppointments = $rescheduling?->client_id === null ? collect() : Appointment::query()->blocking()
            ->where('client_id', $rescheduling->client_id)->whereKeyNot($rescheduling->id)
            ->where('starts_at', '<', $end->utc())->where('ends_at', '>', $start->utc())
            ->get(['starts_at', 'ends_at']);
        $earliest = $notBefore ?? now()->addHours(self::BOOKING_NOTICE_HOURS);
        $previousStart = $rescheduling === null ? null : CarbonImmutable::parse($rescheduling->starts_at, 'UTC');
        $days = [];

        for ($date = $start; $date->lt($end); $date = $date->addDay()) {
            $slots = $this->slots($professional, $date, $existing, $publicBooking, $blocks, notBefore: $notBefore);
            if ($previousStart !== null) {
                $slots = array_filter($slots, fn (array $slot): bool => $slot['start']->gte($earliest)
                    && $slot['start']->ne($previousStart)
                    && ! $clientAppointments->contains(fn (Appointment $appointment): bool => CarbonImmutable::parse($appointment->starts_at, 'UTC')->lt($slot['end'])
                        && CarbonImmutable::parse($appointment->ends_at, 'UTC')->gt($slot['start'])));
            }
            $count = count($slots);
            if ($count > 0) {
                $days[$date->toDateString()] = $count;
            }
        }

        return $days;
    }

    /**
     * @param  Collection<int, Appointment>|null  $existing
     * @param  Collection<int, CalendarBlock>|null  $blocks
     * @return list<array{start: CarbonImmutable, end: CarbonImmutable}>
     */
    public function slots(User $professional, CarbonImmutable $date, ?Collection $existing = null, bool $publicBooking = true, ?Collection $blocks = null, ?int $exceptAppointment = null, ?CarbonImmutable $notBefore = null): array
    {
        $schedule = $professional->availability_schedule;
        if ($schedule === null) {
            return [];
        }

        $settings = $schedule['settings'] ?? [];
        $dateKey = $date->toDateString();

        if ($publicBooking && (($settings['starts_on'] ?? $dateKey) > $dateKey || ($settings['ends_on'] ?? $dateKey) < $dateKey)) {
            return [];
        }

        $duration = $schedule['duration_minutes'];
        $buffer = $settings['buffer_minutes'] ?? 0;
        $ranges = $schedule['days'][$date->dayOfWeekIso - 1];
        foreach ($settings['exceptions'] ?? [] as $exception) {
            if ($exception['date'] === $dateKey) {
                $ranges = $exception['ranges'];
                break;
            }
        }

        $dayStart = $date->utc();
        $dayEnd = $date->addDay()->utc();
        $earliest = $publicBooking ? CarbonImmutable::now('UTC')->addHours(self::BOOKING_NOTICE_HOURS) : $notBefore;
        if ($ranges === [] || ($earliest !== null && $dayEnd->lte($earliest))) {
            return [];
        }

        $existing ??= $this->blockingAppointments($professional, $dayStart, $dayEnd, $buffer, $exceptAppointment);
        $blocks ??= $this->calendarBlocks($professional, $dayStart, $dayEnd);

        $dailyLimit = $settings['daily_limit'] ?? null;
        $booked = $existing->filter(fn (Appointment $appointment): bool => CarbonImmutable::parse($appointment->starts_at, 'UTC')->gte($dayStart)
            && CarbonImmutable::parse($appointment->starts_at, 'UTC')->lt($dayEnd))->count();
        if ($publicBooking && $dailyLimit !== null && $booked >= $dailyLimit) {
            return [];
        }

        $result = [];
        $nextStart = $dayStart;
        foreach ($ranges as $range) {
            $rangeStart = CarbonImmutable::parse($dateKey.' '.$range['start'], self::TIMEZONE)->utc();
            $rangeEnd = CarbonImmutable::parse($dateKey.' '.$range['end'], self::TIMEZONE)->utc();
            $start = $rangeStart->max($nextStart);
            while (($end = $start->addMinutes($duration))->lte($rangeEnd)) {
                $nextStart = $end->addMinutes($buffer);
                if (($earliest === null || $start->gte($earliest))
                    && ! $existing->contains(fn (Appointment $appointment): bool => CarbonImmutable::parse($appointment->starts_at, 'UTC')->lt($end->addMinutes($buffer))
                        && CarbonImmutable::parse($appointment->ends_at, 'UTC')->gt($start->subMinutes($buffer)))
                    && ! $blocks->contains(fn (CalendarBlock $block): bool => CarbonImmutable::parse($block->starts_at, 'UTC')->lt($end)
                        && CarbonImmutable::parse($block->ends_at, 'UTC')->gt($start))) {
                    $result[] = ['start' => $start, 'end' => $end];
                }
                $start = $nextStart;
            }
        }

        return $result;
    }

    /** @return Collection<int, Appointment> */
    private function blockingAppointments(User $professional, CarbonImmutable $start, CarbonImmutable $end, int $buffer, ?int $exceptAppointment = null): Collection
    {
        return Appointment::query()->blocking()->where('professional_id', $professional->id)
            ->when($exceptAppointment !== null, fn (Builder $query) => $query->whereKeyNot($exceptAppointment))
            ->where('starts_at', '<', $end->addMinutes($buffer))
            ->where('ends_at', '>', $start->subMinutes($buffer))
            ->get(['starts_at', 'ends_at']);
    }

    /** @return Collection<int, CalendarBlock> */
    private function calendarBlocks(User $professional, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return CalendarBlock::query()->where('professional_id', $professional->id)
            ->overlapping($start, $end)->get(['starts_at', 'ends_at']);
    }

    public function overlaps(int $professionalId, ?int $clientId, CarbonImmutable $start, CarbonImmutable $end, ?int $exceptAppointment = null): bool
    {
        return CalendarBlock::query()->where('professional_id', $professionalId)->overlapping($start, $end)->exists()
            || Appointment::query()->blocking()
                ->when($exceptAppointment !== null, fn (Builder $query) => $query->whereKeyNot($exceptAppointment))
                ->where(fn (Builder $query) => $query->where('professional_id', $professionalId)->when($clientId !== null, fn (Builder $accounts) => $accounts->orWhere('client_id', $clientId)))
                ->where('starts_at', '<', $end)
                ->where('ends_at', '>', $start)
                ->exists();
    }
}
