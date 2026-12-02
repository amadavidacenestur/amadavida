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

    public const int HOLD_HOURS = 12;

    /** @return array<string, int> */
    public function monthDays(User $professional, CarbonImmutable $month, bool $publicBooking = true): array
    {
        $start = $month->startOfMonth();
        $end = $start->addMonth();
        $buffer = $professional->availability_schedule['settings']['buffer_minutes'] ?? 0;
        $existing = $this->blockingAppointments($professional, $start->utc(), $end->utc(), $buffer);
        $blocks = $this->calendarBlocks($professional, $start->utc(), $end->utc());
        $days = [];

        for ($date = $start; $date->lt($end); $date = $date->addDay()) {
            $count = count($this->slots($professional, $date, $existing, $publicBooking, $blocks));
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
    public function slots(User $professional, CarbonImmutable $date, ?Collection $existing = null, bool $publicBooking = true, ?Collection $blocks = null): array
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
        $earliest = CarbonImmutable::now('UTC')->addHours(48);
        if ($ranges === [] || ($publicBooking && $dayEnd->lte($earliest))) {
            return [];
        }

        $existing ??= $this->blockingAppointments($professional, $dayStart, $dayEnd, $buffer);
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
                if ((! $publicBooking || $start->gte($earliest))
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
    private function blockingAppointments(User $professional, CarbonImmutable $start, CarbonImmutable $end, int $buffer): Collection
    {
        return Appointment::query()->blocking()->where('professional_id', $professional->id)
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

    public function overlaps(int $professionalId, ?int $clientId, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return CalendarBlock::query()->where('professional_id', $professionalId)->overlapping($start, $end)->exists()
            || Appointment::query()->blocking()
                ->where(fn (Builder $query) => $query->where('professional_id', $professionalId)->when($clientId !== null, fn (Builder $accounts) => $accounts->orWhere('client_id', $clientId)))
                ->where('starts_at', '<', $end)
                ->where('ends_at', '>', $start)
                ->exists();
    }
}
