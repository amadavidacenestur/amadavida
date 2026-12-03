<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Services\AppointmentAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ClientReviewSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment(['local', 'staging', 'testing'])) {
            throw new RuntimeException('Client review data can only be seeded in local, staging, or testing.');
        }

        $credentials = DB::transaction(function (): array {
            $credentials = [];
            $assistant = $this->account(UserRole::Assistant, 'Asistente de prueba', 'asistente@demo.amadavida.test', $credentials);
            $professional = $this->account(UserRole::Professional, 'Profesional de prueba', 'profesional@demo.amadavida.test', $credentials);
            $client = $this->account(UserRole::Applicant, 'Cliente de prueba', 'cliente@demo.amadavida.test', $credentials, $professional);

            $this->intake('Solicitud de prueba', 'solicitud@demo.amadavida.test', '+12025550101');
            $interview = $this->intake('Entrevista de prueba', 'entrevista@demo.amadavida.test', '+12025550102');

            $today = CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->startOfDay();
            $past = $today->subDay()->setTime(9, 0);
            $future = $today->addDays(3);
            while ($future->isWeekend()) {
                $future = $future->addDay();
            }
            $future = $future->setTime(9, 0);
            $price = (string) config('appointments.initial_interview_price_usd', '20.00');

            Appointment::query()->firstOrCreate(
                ['intake_request_id' => $interview->getKey()],
                [
                    'professional_id' => $professional->id,
                    'created_by' => $assistant->id,
                    'starts_at' => $past->utc(),
                    'ends_at' => $past->addHour()->utc(),
                    'status' => Appointment::CONFIRMED,
                    'reason' => 'Entrevista inicial de demostración.',
                    'interview_price_usd' => $price,
                ],
            );

            Appointment::query()->firstOrCreate(
                ['client_id' => $client->id, 'professional_id' => $professional->id, 'intake_request_id' => null],
                [
                    'created_by' => $assistant->id,
                    'starts_at' => $future->utc(),
                    'ends_at' => $future->addHour()->utc(),
                    'status' => Appointment::REGISTERED,
                    'reason' => 'Cita de demostración pendiente de pago.',
                ],
            );

            return $credentials;
        });

        if ($credentials === []) {
            $this->command?->info('Las cuentas de prueba ya existen. Sus contraseñas se conservaron.');

            return;
        }

        $this->command?->table(['Perfil', 'Correo', 'Contraseña'], $credentials);
    }

    /** @param list<array{string, string, string}> $credentials */
    private function account(UserRole $role, string $name, string $email, array &$credentials, ?User $professional = null): User
    {
        $account = User::query()->where('email', $email)->first();
        if ($account !== null) {
            if ($account->role !== $role) {
                throw new RuntimeException('A review email already belongs to a different role.');
            }

            return $account;
        }

        $password = Str::password(24, symbols: false);
        $account = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $account->forceFill(['role' => $role, 'email_verified_at' => now()]);

        if ($role === UserRole::Professional) {
            $account->availability_schedule = [
                'duration_minutes' => 60,
                'days' => [...array_fill(0, 5, [['start' => '09:00', 'end' => '12:00']]), [], []],
            ];
        }
        if ($professional !== null) {
            $account->assigned_professional_id = $professional->id;
        }

        $account->save();
        $credentials[] = [$name, $email, $password];

        return $account;
    }

    private function intake(string $name, string $email, string $whatsapp): IntakeRequest
    {
        return IntakeRequest::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'whatsapp' => $whatsapp,
                'reason' => 'Solicitud ficticia para validar el flujo de atención.',
                'data_use_accepted_at' => now(),
                'data_use_notice_version' => '1',
            ],
        );
    }
}
