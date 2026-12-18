<?php

namespace Tests\Feature;

use App\Actions\CreateClinic;
use App\Models\Patient;
use App\Models\TreatmentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_patient_opens_the_plan_without_logging_in_and_the_view_is_counted(): void
    {
        $plan = TreatmentPlan::factory()->withVisit()->create(['language' => 'it']);

        $this->get(route('share.show', $plan->share_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('share/Plan')
                ->where('plan.language', 'it')
                ->where('t.your_treatment_plan', 'Il tuo piano di trattamento')
                ->where('plan.visits.0.items.0.label', 'Impianto dentale'));

        $plan->refresh();
        $this->assertSame(1, $plan->view_count);
        $this->assertSame('viewed', $plan->status);
    }

    public function test_the_patient_can_switch_the_language(): void
    {
        $plan = TreatmentPlan::factory()->withVisit()->create(['language' => 'it']);

        $this->get(route('share.show', ['token' => $plan->share_token, 'lang' => 'de']))
            ->assertInertia(fn ($page) => $page
                ->where('plan.language', 'de')
                ->where('t.your_treatment_plan', 'Ihr Behandlungsplan'));
    }

    public function test_previews_by_the_clinic_are_not_counted(): void
    {
        $user = User::factory()->create();
        $clinic = app(CreateClinic::class)->handle($user, 'Test clinic');
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $plan = TreatmentPlan::factory()->create(['patient_id' => $patient->id, 'clinic_id' => $clinic->id]);

        $this->actingAs($user->fresh())->get(route('share.show', $plan->share_token))->assertOk();

        $this->assertSame(0, $plan->fresh()->view_count);
    }

    public function test_the_print_page_includes_a_qr_code_to_the_animation(): void
    {
        $plan = TreatmentPlan::factory()->withVisit()->create();

        $this->get(route('share.print', $plan->share_token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('share/PlanPrint')
                ->where('animationUrl', fn (string $url) => str_ends_with($url, '#animation'))
                ->where('qrSvg', fn (string $svg) => str_starts_with($svg, '<svg')));
    }

    public function test_the_patient_can_accept_the_plan(): void
    {
        $plan = TreatmentPlan::factory()->withVisit()->create();

        $this->post(route('share.accept', $plan->share_token), ['name' => 'Jeremy Hastings', 'agree' => true])
            ->assertRedirect();

        $plan->refresh();
        $this->assertSame('accepted', $plan->status);
        $this->assertSame('Jeremy Hastings', $plan->accepted_name);
        $this->assertNotNull($plan->accepted_at);
    }

    public function test_accepting_requires_the_checkbox(): void
    {
        $plan = TreatmentPlan::factory()->withVisit()->create();

        $this->post(route('share.accept', $plan->share_token), ['name' => 'Jeremy'])
            ->assertSessionHasErrors('agree');
    }

    public function test_an_unknown_link_shows_not_found(): void
    {
        $this->get('/p/'.str_repeat('a', 40))->assertNotFound();
    }
}
