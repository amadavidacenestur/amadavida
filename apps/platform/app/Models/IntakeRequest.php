<?php

namespace App\Models;

use App\Enums\InterviewOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'email', 'whatsapp', 'reason', 'data_use_accepted_at', 'data_use_notice_version'])]
#[Hidden(['discard_reason'])]
class IntakeRequest extends Model
{
    public const string DATA_USE_NOTICE_VERSION = '1';

    /** @return array<string, list<string>> */
    public static function contactRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9](?:[ ()-]*[0-9]){6,14}$/D'],
        ];
    }

    public static function normalizeWhatsApp(string $value): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $value) ?? '';

        return preg_match('/^09[0-9]{8}$/D', $phone) === 1 ? '+593'.substr($phone, 1) : $phone;
    }

    /** @return HasMany<Appointment, $this> */
    public function interviews(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return HasOne<Appointment, $this> */
    public function activeInterview(): HasOne
    {
        return $this->hasOne(Appointment::class)->where(fn (Builder $query) => $query->blocking()
            ->where(fn (Builder $outcome) => $outcome->whereNull('interview_outcome')
                ->orWhere('interview_outcome', '!=', InterviewOutcome::NoShow->value)));
    }

    protected function casts(): array
    {
        return [
            'reason' => 'encrypted',
            'discard_reason' => 'encrypted',
            'data_use_accepted_at' => 'immutable_datetime',
        ];
    }
}
