<?php

namespace Database\Seeders;

use App\Actions\Memories\SyncMemoryTags;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * A realistic personal account to explore Life OS. Dates are relative to
 * today so the demo always looks alive. Running it twice does nothing.
 *
 * Login: demo@lifeos.test / password
 */
class DemoSeeder extends Seeder
{
    public function run(SyncMemoryTags $syncTags): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'demo@lifeos.test'],
            [
                'name' => 'Lucía Martín',
                'password' => Hash::make('password'),
                'timezone' => 'Europe/Madrid',
                'locale' => 'es',
                'email_verified_at' => now(),
            ],
        );

        if ($user->tasks()->exists() || $user->events()->exists()) {
            $this->command->info('Demo data already present, skipping.');

            return;
        }

        $user->forceFill(['weekly_workout_target' => 4])->save();

        $today = $user->localToday();
        $tz = $user->timezone;
        $at = fn (int $days, string $time) => CarbonImmutable::parse($today->addDays($days)->toDateString().' '.$time, $tz)->utc();
        $date = fn (int $days) => $today->addDays($days)->toDateString();

        // Calendar
        foreach ([
            ['Yoga', 0, '08:00', '09:00', 'sport', 'Estudio Prana'],
            ['Comida con mamá', 0, '14:00', '15:30', 'family', 'Casa'],
            ['Dentista', 2, '10:30', '11:00', 'appointment', 'Clínica Sonrisa'],
            ['Cine con Pablo', 3, '20:30', '22:30', 'leisure', 'Cines Golem'],
            ['Cena de cumpleaños de Ana', 5, '21:00', '23:30', 'social', 'La Tasquita'],
            ['Revisión médica anual', 9, '09:15', '10:00', 'health', 'Centro de salud'],
        ] as [$title, $day, $start, $end, $category, $location]) {
            $user->events()->create([
                'title' => $title,
                'starts_at' => $at($day, $start),
                'ends_at' => $at($day, $end),
                'category' => $category,
                'location' => $location,
            ]);
        }

        $user->events()->create([
            'title' => 'Puente de noviembre',
            'starts_at' => $date(20).' 00:00:00',
            'ends_at' => $date(22).' 00:00:00',
            'all_day' => true,
            'category' => 'leisure',
        ]);

        // People
        $ana = $user->people()->create([
            'name' => 'Ana Martín',
            'relationship' => 'Hermana',
            'birthday_month' => $today->addDays(5)->month,
            'birthday_day' => $today->addDays(5)->day,
            'birth_year' => 1993,
            'notes' => "Le encantan las orquídeas y el chocolate negro.\nTalla M.",
        ]);
        $user->people()->create([
            'name' => 'Pablo Ruiz',
            'relationship' => 'Amigo',
            'birthday_month' => 2,
            'birthday_day' => 29,
            'phone' => '+34 600 000 000',
            'last_seen_on' => $date(-12),
        ]);
        $user->people()->create([
            'name' => 'Abuela Carmen',
            'relationship' => 'Abuela',
            'birthday_month' => $today->addMonths(3)->month,
            'birthday_day' => 3,
            'notes' => 'Llamarla los domingos.',
        ]);

        // Documents
        $passport = $user->documents()->create([
            'name' => 'Pasaporte',
            'type' => 'passport',
            'identifier' => 'PAA123456',
            'issued_on' => $today->subYears(10)->addDays(25)->toDateString(),
            'expires_on' => $date(25),
            'reminder_days_before' => 60,
        ]);
        $user->documents()->create(['name' => 'DNI', 'type' => 'dni', 'expires_on' => $today->addYears(4)->toDateString()]);
        $user->documents()->create(['name' => 'Seguro del coche', 'type' => 'vehicle', 'expires_on' => $date(-3), 'notes' => 'Mapfre, póliza anual.']);
        $user->documents()->create(['name' => 'Tarjeta sanitaria europea', 'type' => 'medical']);

        // Trips
        $trip = $user->trips()->create([
            'name' => 'Fin de semana en Lisboa',
            'destination' => 'Lisboa, Portugal',
            'starts_on' => $date(10),
            'ends_on' => $date(12),
            'status' => 'booked',
            'description' => 'Escapada con Pablo. Pendiente reservar cena en Alfama.',
        ]);
        foreach ([
            ['flight', 'Vuelo TP1027 Madrid → Lisboa', $date(10).' 09:40:00', $date(10).' 10:05:00', 'Aeropuerto T2', 'XK2P9L'],
            ['hotel', 'Hotel Lumiares', $date(10).' 15:00:00', $date(12).' 11:00:00', 'Bairro Alto', 'BK-88213'],
            ['activity', 'Tranvía 28 y miradores', $date(11).' 10:00:00', null, 'Alfama', null],
            ['flight', 'Vuelo TP1028 Lisboa → Madrid', $date(12).' 19:20:00', $date(12).' 21:40:00', 'Humberto Delgado', 'XK2P9L'],
        ] as [$type, $title, $start, $end, $location, $reference]) {
            $trip->items()->create([
                'type' => $type,
                'title' => $title,
                'starts_at' => $start,
                'ends_at' => $end,
                'location' => $location,
                'booking_reference' => $reference,
                'metadata' => ['has_start_time' => true, 'has_end_time' => $end !== null],
            ]);
        }
        $user->trips()->create([
            'name' => 'Verano en Menorca',
            'destination' => 'Menorca',
            'starts_on' => $today->addMonths(8)->toDateString(),
            'ends_on' => $today->addMonths(8)->addDays(9)->toDateString(),
            'status' => 'planned',
        ]);
        $user->trips()->create([
            'name' => 'Navidad en Asturias',
            'destination' => 'Oviedo',
            'starts_on' => $today->subMonths(10)->toDateString(),
            'ends_on' => $today->subMonths(10)->addDays(5)->toDateString(),
            'status' => 'completed',
        ]);

        // Health
        $race = $user->healthGoals()->create([
            'title' => 'Media maratón de Valencia',
            'type' => 'race',
            'target_date' => $date(24),
            'target_value' => 21.1,
            'current_value' => 16,
            'unit' => 'km',
        ]);
        $user->healthGoals()->create(['title' => 'Dormir 7 horas', 'type' => 'health']);

        foreach ([
            [-1, 'running', 'Rodaje suave', 8.2, 48, 4],
            [-3, 'strength', 'Gimnasio: piernas', null, 55, 7],
            [-4, 'running', 'Series 6×1000', 10.5, 58, 8],
            [-6, 'walking', 'Paseo por el Retiro', 5.1, 70, 2],
            [-8, 'running', 'Tirada larga', 16, 95, 6],
            [-10, 'mobility', 'Estiramientos', null, 25, 2],
        ] as [$day, $type, $title, $km, $minutes, $rpe]) {
            $user->workouts()->create([
                'workout_date' => $date($day),
                'type' => $type,
                'title' => $title,
                'distance_km' => $km,
                'duration_seconds' => $minutes * 60,
                'rpe' => $rpe,
            ]);
        }

        $water = $user->habits()->create(['name' => 'Beber 2 L de agua', 'frequency' => 'daily']);
        $read = $user->habits()->create(['name' => 'Leer 20 minutos', 'frequency' => 'daily']);
        $user->habits()->create(['name' => 'Gimnasio', 'frequency' => 'weekly', 'target_per_week' => 3]);

        foreach ([[$water, [-1, -2, -3, -5]], [$read, [-1, -4]]] as [$habit, $days]) {
            foreach ($days as $day) {
                $habit->logs()->create(['log_date' => $date($day), 'completed' => true, 'user_id' => $user->id]);
            }
        }

        // Tasks
        foreach ([
            ['Comprar regalo para Ana', $date(2), null, 'high', 'social', 'person', $ana->id],
            ['Renovar el seguro del coche', $date(-1), null, 'high', 'documents', null, null],
            ['Pedir cita para renovar el pasaporte', $date(0), null, 'normal', 'documents', 'document', $passport->id],
            ['Check-in online del vuelo', $date(9), '09:40', 'normal', 'travel', 'trip', $trip->id],
            ['Comprar geles para la media', $date(15), null, 'low', 'sport', 'health_goal', $race->id],
            ['Llamar a la abuela', $date(0), '19:00', 'normal', 'family', null, null],
            ['Ordenar el trastero', null, null, 'low', 'home', null, null],
        ] as [$title, $due, $time, $priority, $category, $relatedType, $relatedId]) {
            $user->tasks()->create([
                'title' => $title,
                'due_date' => $due,
                'due_time' => $time,
                'priority' => $priority,
                'category' => $category,
                'related_type' => $relatedType,
                'related_id' => $relatedId,
            ]);
        }

        // Memories
        foreach ([
            ['Casa Lucio', 'Pedir los huevos rotos con poca sal. Mejor reservar mesa arriba.', 'Comida', -30, ['restaurantes', 'Madrid']],
            ['Tallas', 'Zapatillas de correr: 39,5 en Asics, 40 en Nike. Vaqueros: 38.', 'Ropa', null, ['tallas']],
            ['Hotel en Oporto', 'El Hotel da Música estaba genial, pero pedir habitación interior: la calle es ruidosa.', 'Viajes', -200, ['hoteles', 'Portugal']],
            [null, 'A Ana le gustó mucho el libro "La península de las casas vacías".', 'Regalos', null, ['regalos', 'Ana']],
        ] as [$title, $content, $category, $day, $tags]) {
            $memory = $user->memories()->create([
                'title' => $title,
                'content' => $content,
                'category' => $category,
                'happened_on' => $day === null ? null : $date($day),
            ]);
            $syncTags->handle($memory, $tags);
        }

        $this->command->info('Demo account ready: demo@lifeos.test / password');
    }
}
