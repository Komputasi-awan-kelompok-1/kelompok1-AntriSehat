<?php

namespace Tests\Feature;

use App\Models\QueueTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

/** Tantangan Azure K05: endpoint reset antrean yang dipanggil Azure Functions (Timer trigger). */
class DailyResetEndpointTest extends TestCase
{
    use CreatesClinicData;
    use RefreshDatabase;

    private const URL = '/api/queues/reset-daily';

    private function ticket(string $date, int $number, string $status, string $poly = 'Umum'): QueueTicket
    {
        return QueueTicket::create([
            'patient_name' => "P{$number}", 'poly' => $poly, 'queue_number' => $number, 'date' => $date, 'status' => $status,
        ]);
    }

    public function test_endpoint_requires_the_staff_token(): void
    {
        config(['antrisehat.staff_token' => 'rahasia-123']);

        $this->postJson(self::URL)->assertStatus(401)->assertJson(['code' => 'UNAUTHORIZED']);
        $this->postJson(self::URL, [], ['X-Staff-Token' => 'salah'])->assertStatus(401);
        $this->postJson(self::URL, [], ['X-Staff-Token' => 'rahasia-123'])->assertOk();
        $this->postJson(self::URL, [], ['Authorization' => 'Bearer rahasia-123'])->assertOk();
    }

    public function test_endpoint_is_closed_in_production_when_no_token_is_configured(): void
    {
        $this->app['env'] = 'production';
        config(['antrisehat.staff_token' => null]);

        $this->postJson(self::URL)->assertStatus(401);
    }

    public function test_endpoint_only_accepts_post(): void
    {
        $this->getJson(self::URL)->assertStatus(405);
    }

    public function test_endpoint_closes_stale_tickets_from_previous_days_only(): void
    {
        $this->freezeClinicTime('2026-11-17 00:00:05');

        $staleWaiting = $this->ticket('2026-11-16', 1, 'waiting');
        $staleCalled = $this->ticket('2026-11-16', 2, 'called');
        $staleFinished = $this->ticket('2026-11-16', 3, 'finished');
        $todayWaiting = $this->ticket('2026-11-17', 1, 'waiting');

        $this->postJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.date', '2026-11-17')
            ->assertJsonPath('data.timezone', 'Asia/Jakarta')
            ->assertJsonPath('data.cancelled', 1)
            ->assertJsonPath('data.finished', 1);

        $this->assertSame('cancelled', $staleWaiting->fresh()->status);
        $this->assertSame('finished', $staleCalled->fresh()->status);
        $this->assertSame('finished', $staleFinished->fresh()->status);
        $this->assertSame('waiting', $todayWaiting->fresh()->status, 'Tiket hari ini tidak boleh tersentuh');
    }

    public function test_endpoint_is_idempotent(): void
    {
        $this->freezeClinicTime('2026-11-17 00:00:05');
        $this->ticket('2026-11-16', 1, 'waiting');

        $this->postJson(self::URL)->assertOk()->assertJsonPath('data.cancelled', 1);
        $this->postJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.cancelled', 0)
            ->assertJsonPath('data.finished', 0);
    }

    public function test_queue_numbers_start_again_from_one_after_the_reset(): void
    {
        $this->makeDoctor();
        $this->freezeClinicTime('2026-11-16 09:00:00');
        $this->postJson('/api/queues', ['poly' => 'Umum', 'patient_name' => 'Ani'])->assertCreated();
        $this->postJson('/api/queues', ['poly' => 'Umum', 'patient_name' => 'Budi'])
            ->assertCreated()->assertJsonPath('data.queue_number', 2);

        $this->freezeClinicTime('2026-11-17 00:00:05');
        $this->postJson(self::URL)->assertOk()->assertJsonPath('data.cancelled', 2);

        $this->postJson('/api/queues', ['poly' => 'Umum', 'patient_name' => 'Citra'])
            ->assertCreated()->assertJsonPath('data.queue_number', 1);
    }
}
