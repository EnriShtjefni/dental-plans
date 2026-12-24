<?php

namespace Tests\Feature;

use App\Actions\CreateClinic;
use App\Models\Patient;
use App\Models\TreatmentPlan;
use App\Models\User;
use App\Services\PlanPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class TreatmentPlanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        app(CreateClinic::class)->handle($this->user, 'Test clinic');
        $this->user->refresh();
        $this->patient = Patient::factory()->create(['clinic_id' => $this->user->clinic_id, 'language' => 'it']);
    }

    private function newPlan(): TreatmentPlan
    {
        $this->actingAs($this->user)->post(route('plans.store', $this->patient));

        return TreatmentPlan::latest('id')->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(TreatmentPlan $plan, array $overrides = []): array
    {
        $implant = $this->user->clinic->procedures()->where('code', 'implant_standard')->firstOrFail();

        return array_replace_recursive([
            'title' => 'Option A',
            'language' => 'it',
            'currency' => 'EUR',
            'dentist_id' => $this->user->id,
            'valid_until' => now()->addMonth()->toDateString(),
            'xray_taken_at' => null,
            'is_preliminary' => true,
            'patient_note' => 'Ciao!',
            'discount_type' => 'amount',
            'discount_value' => 100,
            'chart' => [
                '16' => ['conditions' => ['missing']],
                '46' => ['conditions' => ['caries'], 'caries' => ['O', 'M']],
                '99' => ['conditions' => ['missing']], // not a tooth: dropped
            ],
            'visits' => [
                [
                    'id' => $plan->visits()->first()->id,
                    'title' => null,
                    'stay_days' => 5,
                    'wait_value' => 3,
                    'wait_unit' => 'months',
                    'notes' => null,
                    'items' => [
                        [
                            'id' => (string) Str::uuid(),
                            'procedure_id' => $implant->id,
                            'name' => $implant->name,
                            'category' => 'implants',
                            'unit' => 'tooth',
                            'visual' => 'implant',
                            'teeth' => [16, 26],
                            'surfaces' => [],
                            'quantity' => 2,
                            'unit_price' => 450,
                            'note' => null,
                        ],
                    ],
                ],
                [
                    'id' => (string) Str::uuid(),
                    'title' => 'Crowns',
                    'stay_days' => 4,
                    'wait_value' => null,
                    'wait_unit' => 'months',
                    'notes' => null,
                    'items' => [
                        [
                            'id' => (string) Str::uuid(),
                            'procedure_id' => null,
                            'name' => ['en' => 'Zirconia crown on implant'],
                            'category' => 'prosthetics',
                            'unit' => 'tooth',
                            'visual' => 'crown',
                            'teeth' => [16, 26],
                            'surfaces' => [],
                            'quantity' => 2,
                            'unit_price' => 280,
                            'note' => 'Shade A2',
                        ],
                    ],
                ],
            ],
        ], $overrides);
    }

    public function test_a_new_plan_starts_with_one_visit_in_the_patients_language(): void
    {
        $plan = $this->newPlan();

        $this->assertSame('it', $plan->language);
        $this->assertSame(1, $plan->visits()->count());

        $this->actingAs($this->user)
            ->get(route('plans.edit', $plan))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('plans/Edit')
                ->where('plan.id', $plan->id)
                ->has('procedures')
                ->has('translations.it'));
    }

    public function test_autosave_stores_the_chart_visits_items_and_totals(): void
    {
        $plan = $this->newPlan();

        $this->actingAs($this->user)
            ->putJson(route('plans.update', $plan), $this->payload($plan))
            ->assertOk()
            ->assertJson(['subtotal' => 1460, 'total' => 1360]);

        $plan->refresh();
        $this->assertSame('Option A', $plan->title);
        $this->assertSame(['16', '46'], array_map('strval', array_keys($plan->chart)));
        $this->assertSame(['O', 'M'], $plan->chart[46]['caries']);
        $this->assertSame(2, $plan->visits()->count());
        $this->assertSame(2, $plan->items()->count());
        $this->assertSame('1360.00', $plan->total);

        // Saving again with one visit removes the other visit and its items.
        $payload = $this->payload($plan);
        $payload['visits'] = [$payload['visits'][0]];

        $this->actingAs($this->user)->putJson(route('plans.update', $plan), $payload)->assertOk();

        $this->assertSame(1, $plan->visits()->count());
        $this->assertSame(1, $plan->items()->count());
    }

    public function test_autosave_rejects_invalid_teeth(): void
    {
        $plan = $this->newPlan();
        $payload = $this->payload($plan);
        $payload['visits'][0]['items'][0]['teeth'] = [19];

        $this->actingAs($this->user)
            ->putJson(route('plans.update', $plan), $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('visits.0.items.0.teeth.0');
    }

    public function test_a_plan_can_be_duplicated_and_deleted(): void
    {
        $plan = $this->newPlan();
        $this->actingAs($this->user)->putJson(route('plans.update', $plan), $this->payload($plan))->assertOk();

        $this->actingAs($this->user)->post(route('plans.duplicate', $plan))->assertRedirect();

        $copy = TreatmentPlan::latest('id')->firstOrFail();
        $this->assertNotSame($plan->share_token, $copy->share_token);
        $this->assertSame(2, $copy->items()->count());
        $this->assertSame('draft', $copy->status);

        $this->actingAs($this->user)->delete(route('plans.destroy', $plan))->assertRedirect(route('patients.show', $this->patient));
        $this->assertModelMissing($plan);
    }

    public function test_the_xray_can_be_uploaded_and_shown(): void
    {
        Storage::fake('local');
        $plan = $this->newPlan();

        $this->actingAs($this->user)
            ->post(route('plans.xray.store', $plan), ['xray' => UploadedFile::fake()->image('opg.jpg', 1200, 600)], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonStructure(['url']);

        $plan->refresh();
        Storage::disk('local')->assertExists($plan->xray_path);

        // After logging out, the browser must not be able to show it again.
        $this->actingAs($this->user)->get(route('plans.xray.show', $plan))->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        // The patient needs no login, so only the patient's own device may keep it.
        Auth::logout();
        $this->get(route('share.xray', $plan->share_token))->assertOk()->assertHeader('Cache-Control', 'max-age=86400, private');
    }

    public function test_marking_as_sent_changes_the_status(): void
    {
        $plan = $this->newPlan();

        $this->actingAs($this->user)->postJson(route('plans.sent', $plan))->assertOk();

        $this->assertSame('sent', $plan->fresh()->status);
        $this->assertNotNull($plan->fresh()->sent_at);
    }

    public function test_the_pdf_is_served_inline(): void
    {
        $plan = $this->newPlan();
        $file = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($file, '%PDF-1.4 fake');

        $this->mock(PlanPdf::class, function (MockInterface $mock) use ($file): void {
            $mock->shouldReceive('path')->andReturn($file);
            $mock->shouldReceive('filename')->andReturn('plan.pdf');
        });

        $this->actingAs($this->user)
            ->get(route('plans.pdf', $plan))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private');

        Auth::logout();
        $this->get(route('share.pdf', $plan->share_token))->assertOk()->assertHeader('Cache-Control', 'private');
    }

    public function test_dentists_cannot_open_plans_of_another_clinic(): void
    {
        $other = TreatmentPlan::factory()->withVisit()->create();

        $this->actingAs($this->user)->get(route('plans.edit', $other))->assertForbidden();
        $this->actingAs($this->user)->putJson(route('plans.update', $other), [])->assertForbidden();
    }
}
