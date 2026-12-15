<?php

namespace Tests\Feature;

use App\Filament\Resources\ReadingResource\Pages\ViewReading;
use App\Jobs\PruneMeterPhotos;
use App\Models\AuditEvent;
use App\Models\Connection;
use App\Models\MeterPhoto;
use App\Models\Period;
use App\Models\Reading;
use App\Models\User;
use App\Services\ReadingService;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MeterWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['swacam.demo' => true, 'swacam.demo_password' => 'OnlyForAutomatedTests!2026', 'swacam.ai_mode' => 'fixture']);
        $this->seed(DemoSeeder::class);
        Storage::fake('local');
    }

    private function payload(User $user): array
    {
        $photo = MeterPhoto::create(['user_id' => $user->id, 'path' => 'test.jpg', 'extraction_status' => 'readable', 'ai_stand' => 1275]);
        $connection = Connection::where('user_id', $user->id)->firstOrFail();
        $period = Period::orderByDesc('month')->first();

        return [
            'photo_id' => $photo->id, 'period_id' => $period->id, 'stand' => 1275,
            'baseline_id' => app(ReadingService::class)->baseline($connection, $period)['id'],
            'request_key' => (string) Str::uuid(), 'confirmed' => true,
        ];
    }

    public function test_submit_is_idempotent_and_operator_correction_is_audited(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $payload = $this->payload($user);
        $this->actingAs($user)->post('/readings', $payload)->assertRedirect();
        $this->post('/readings', $payload)->assertRedirect();
        $reading = Reading::where('request_key', $payload['request_key'])->firstOrFail();
        $this->assertSame(25, $reading->consumption);
        $this->assertSame(125000, $reading->estimate);
        $this->assertSame(1, AuditEvent::where('reading_id', $reading->id)->count());
        $operator = User::where('role', 'operator')->firstOrFail();
        $this->actingAs($operator)->postJson("/operator/readings/{$reading->id}/decision", ['version' => 1, 'status' => 'approved', 'stand' => 1270, 'reason' => 'Foto menunjukkan 001270'])->assertOk();
        $reading->refresh();
        $this->assertSame(20, $reading->consumption);
        $this->assertSame(100000, $reading->estimate);
        $this->assertSame(125000, $reading->original_estimate);
        $this->assertSame(2, AuditEvent::where('reading_id', $reading->id)->count());
        $this->postJson("/operator/readings/{$reading->id}/decision", ['version' => 1, 'status' => 'rejected', 'reason' => 'Stale'])->assertConflict();
    }

    public function test_customers_cannot_view_others_photos_reports_or_decide(): void
    {
        $owner = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $other = User::where('email', 'pelanggan2@example.test')->firstOrFail();
        $reading = app(ReadingService::class)->submit($owner, $this->payload($owner));
        $this->actingAs($other)->get('/readings/'.$reading->id)->assertForbidden();
        $this->get('/meter-photos/'.$reading->meter_photo_id)->assertForbidden();
        $this->postJson("/operator/readings/{$reading->id}/decision", ['version' => 1, 'status' => 'approved'])->assertForbidden();
        $this->get('/operator')->assertForbidden();
    }

    public function test_rejection_requires_reason_and_allows_new_report(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $reading = app(ReadingService::class)->submit($user, $this->payload($user));
        $operator = User::where('role', 'operator')->firstOrFail();
        $this->actingAs($operator)->postJson("/operator/readings/{$reading->id}/decision", ['version' => 1, 'status' => 'rejected'])->assertUnprocessable();
        $this->postJson("/operator/readings/{$reading->id}/decision", ['version' => 1, 'status' => 'rejected', 'reason' => 'Mohon foto ulang'])->assertOk();
        $replacement = app(ReadingService::class)->submit($user, $this->payload($user));
        $this->assertSame($reading->id, $replacement->replaces_id);
    }

    public function test_duplicate_period_and_changed_idempotent_payload_are_rejected(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $data = $this->payload($user);
        $this->actingAs($user)->post('/readings', $data)->assertRedirect();
        $this->postJson('/readings', [...$data, 'stand' => 1280])->assertConflict();
        $this->postJson('/readings', $this->payload($user))->assertConflict();
    }

    public function test_upload_and_fixture_ocr_are_explicit_and_private(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $response = $this->actingAs($user)->postJson('/meter-photos', ['photo' => UploadedFile::fake()->image('meter.jpg'), 'consent' => true])->assertCreated();
        $id = $response->json('id');
        $this->postJson("/meter-photos/{$id}/extract")->assertOk()->assertJson(['ai_stand' => 1275, 'simulated' => true]);
        $this->get("/meter-photos/{$id}")->assertOk()->assertHeader('cache-control', 'no-store, private');
        $this->postJson('/meter-photos', ['photo' => UploadedFile::fake()->create('meter.pdf', 10, 'application/pdf'), 'consent' => true])->assertUnprocessable();
    }

    public function test_closed_period_and_stale_baseline_are_rejected(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $data = $this->payload($user);
        $this->actingAs($user)->postJson('/readings', [...$data, 'baseline_id' => null])->assertConflict();
        Period::whereKey($data['period_id'])->update(['closes_at' => now()->subMinute()]);
        $this->postJson('/readings', $data)->assertUnprocessable();
    }

    public function test_photo_retention_removes_file_without_deleting_report_history(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $payload = $this->payload($user);
        $reading = app(ReadingService::class)->submit($user, $payload);
        $photo = MeterPhoto::findOrFail($payload['photo_id']);
        Storage::disk('local')->put($photo->path, 'test fixture');
        $photo->forceFill(['created_at' => now()->subDays(31)])->save();
        (new PruneMeterPhotos)->handle();
        (new PruneMeterPhotos)->handle();
        Storage::disk('local')->assertMissing($photo->path);
        $this->assertSame('expired', $photo->fresh()->extraction_status);
        $this->assertNotNull($reading->fresh());
        $this->actingAs($user)->get('/meter-photos/'.$photo->id)->assertNotFound();
    }

    public function test_linked_customer_cannot_delete_account_or_report_history(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $this->actingAs($user)->delete('/settings/profile', ['password' => config('swacam.demo_password')])->assertSessionHasErrors('password');
        $this->assertNotNull($user->fresh());
        $this->assertAuthenticatedAs($user);
    }

    public function test_operator_can_open_filament_queue_and_reading_detail(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $reading = app(ReadingService::class)->submit($user, $this->payload($user));
        $this->actingAs(User::where('role', 'operator')->firstOrFail());
        $this->get('/operator')->assertOk();
        $this->get('/operator/readings')->assertOk();
        $this->get('/operator/readings/'.$reading->id)->assertOk();
    }

    public function test_leading_zeros_are_accepted_without_weakening_digit_validation(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $data = $this->payload($user);
        $this->actingAs($user)->postJson('/readings/preview', ['period_id' => $data['period_id'], 'stand' => '001275'])->assertOk()->assertJson(['consumption' => 25, 'estimate' => 125000]);
        foreach (['-1', '12.5', '1e3', '1234567890', 'abc'] as $invalid) {
            $this->postJson('/readings/preview', ['period_id' => $data['period_id'], 'stand' => $invalid])->assertUnprocessable();
        }
        $this->post('/readings', [...$data, 'stand' => '001275'])->assertRedirect();
        $this->assertSame(1275, Reading::where('request_key', $data['request_key'])->value('customer_stand'));
    }

    public function test_filament_action_refreshes_verified_values_without_page_reload(): void
    {
        $user = User::where('email', 'pelanggan1@example.test')->firstOrFail();
        $reading = app(ReadingService::class)->submit($user, $this->payload($user));
        $this->actingAs(User::where('role', 'operator')->firstOrFail());
        Filament::setCurrentPanel(Filament::getPanel('operator'));
        Livewire::test(ViewReading::class, ['record' => (string) $reading->id])
            ->callAction('approved', data: ['version' => 1, 'stand' => 1270, 'reason' => 'Koreksi pengujian'])
            ->assertHasNoActionErrors()
            ->assertSet('record.status', 'approved')
            ->assertSet('record.estimate', 100000);
    }
}
