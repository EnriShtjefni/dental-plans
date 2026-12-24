<?php

namespace Tests\Feature;

use App\Actions\CreateClinic;
use App\Models\Patient;
use App\Models\PatientForm;
use App\Models\TreatmentPlan;
use App\Models\User;
use App\Support\Dental;
use App\Support\FormTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class PatientFormTest extends TestCase
{
    use RefreshDatabase;

    private const string SIGNATURE = 'M52.5 120Q60 80 75.5 92.1Q90 104.2 101 88Q112 71.8 130 96L141 101';

    private User $user;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Arben Hoxha', 'title' => 'Dr.']);
        app(CreateClinic::class)->handle($this->user, 'Test clinic');
        $this->user->refresh();
        $this->patient = Patient::factory()->create([
            'clinic_id' => $this->user->clinic_id,
            'first_name' => 'Marco',
            'last_name' => 'Rossi',
            'phone' => '+39 333 123 4567',
            'language' => 'it',
        ]);
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function medicalHistory(array $answers = [], string $language = 'it'): array
    {
        return ['language' => $language, 'answers' => [
            'full_name' => 'Marco Rossi',
            'birth_date' => '1970-03-12',
            'phone' => '+39 333 123 4567',
            'gp' => null,
            'medicines' => false,
            'allergies' => true,
            'details' => 'Penicillina',
            'heart' => false,
            'diabetes' => false,
            'breathing' => false,
            'epilepsy' => false,
            'bleeding' => false,
            'liver_kidney' => false,
            'infection' => false,
            'cancer_treatment' => false,
            'pregnancy' => false,
            'smoking' => true,
            'other' => null,
            'patient_signature' => self::SIGNATURE,
            ...$answers,
        ]];
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function consent(array $answers = [], string $language = 'it'): array
    {
        return ['language' => $language, 'answers' => [
            'full_name' => 'Marco Rossi',
            'birth_date' => '1970-03-12',
            'dentist' => 'Dr. Arben Hoxha',
            'treatment' => 'Impianto dentale (16)',
            'involves' => true,
            'risks' => true,
            'options' => true,
            'cost' => true,
            'aftercare' => true,
            'patient_signature' => self::SIGNATURE,
            'dentist_signature' => self::SIGNATURE,
            ...$answers,
        ]];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sign(string $type, array $data): PatientForm
    {
        $id = $this->actingAs($this->user)
            ->postJson(route('forms.store', [$this->patient, $type]), $data)
            ->assertCreated()
            ->json('id');

        return PatientForm::findOrFail($id);
    }

    public function test_the_tablet_page_opens_in_the_patients_language_with_the_known_details(): void
    {
        $this->actingAs($this->user)
            ->get(route('forms.create', [$this->patient, 'medical_history']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('tablet/Form')
                ->where('language', 'it')
                ->where('documents.it.title', 'Questionario anamnestico')
                ->where('documents.en.title', 'Medical History Form')
                ->where('known.full_name', 'Marco Rossi')
                ->where('known.phone', '+39 333 123 4567')
                ->where('treatments', []));
    }

    public function test_a_signed_medical_history_is_saved_for_the_patient(): void
    {
        $form = $this->sign('medical_history', $this->medicalHistory());

        $this->assertSame($this->patient->id, $form->patient_id);
        $this->assertSame($this->user->clinic_id, $form->clinic_id);
        $this->assertSame($this->user->id, $form->created_by);
        $this->assertSame('it', $form->language);
        $this->assertTrue($form->answers['allergies']);
        $this->assertFalse($form->answers['heart']);
        $this->assertSame('Penicillina', $form->answers['details']);
        $this->assertSame(self::SIGNATURE, $form->answers['patient_signature']);
        $this->assertEqualsWithDelta(now()->getTimestamp(), $form->signed_at->getTimestamp(), 5);

        $this->get(route('patients.show', $this->patient))
            ->assertInertia(fn ($page) => $page
                ->has('forms', 1)
                ->where('forms.0.id', $form->id)
                ->where('forms.0.type', 'medical_history')
                ->missing('forms.0.answers'));
    }

    public function test_every_question_and_the_signature_are_required_in_the_patients_language(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('forms.store', [$this->patient, 'medical_history']), $this->medicalHistory([
                'full_name' => '',
                'heart' => null,
                'patient_signature' => '',
            ]))
            ->assertJsonValidationErrors([
                'answers.full_name' => 'Compila questo campo.',
                'answers.heart' => 'Rispondi sì o no.',
                'answers.patient_signature' => 'Firma qui.',
            ]);

        $this->assertDatabaseCount('patient_forms', 0);
    }

    public function test_details_are_only_required_after_a_yes(): void
    {
        $url = route('forms.store', [$this->patient, 'medical_history']);

        $this->actingAs($this->user)
            ->postJson($url, $this->medicalHistory(['medicines' => true, 'allergies' => false, 'details' => '']))
            ->assertJsonValidationErrors('answers.details');

        $this->actingAs($this->user)
            ->postJson($url, $this->medicalHistory(['medicines' => false, 'allergies' => false, 'details' => '']))
            ->assertCreated();
    }

    public function test_a_dot_or_other_text_is_not_accepted_as_a_signature(): void
    {
        foreach (['M10 10L10 10', str_repeat('M10 10 <script>', 10)] as $signature) {
            $this->actingAs($this->user)
                ->postJson(route('forms.store', [$this->patient, 'medical_history']), $this->medicalHistory(['patient_signature' => $signature]))
                ->assertJsonValidationErrors('answers.patient_signature');
        }
    }

    public function test_consent_needs_every_point_explained_and_both_signatures(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('forms.store', [$this->patient, 'consent']), $this->consent([
                'treatment' => '',
                'risks' => false,
                'dentist_signature' => '',
            ]))
            ->assertJsonValidationErrors(['answers.treatment', 'answers.risks', 'answers.dentist_signature'])
            ->assertJsonMissingValidationErrors(['answers.involves', 'answers.patient_signature']);

        $form = $this->sign('consent', $this->consent());

        $this->assertSame('Impianto dentale (16)', $form->answers['treatment']);
    }

    public function test_the_consent_form_starts_with_the_dentist_and_the_treatments_of_the_plan(): void
    {
        $this->travel(-10)->days();
        $old = TreatmentPlan::factory()->withVisit()->create(['patient_id' => $this->patient->id]);
        $old->items()->update(['name' => ['en' => 'Old treatment']]);
        $this->travelBack();
        TreatmentPlan::factory()->withVisit()->create(['patient_id' => $this->patient->id]);
        // A newer plan without treatments is not used.
        $this->travel(1)->days();
        TreatmentPlan::factory()->create(['patient_id' => $this->patient->id]);

        $this->actingAs($this->user)
            ->get(route('forms.create', [$this->patient, 'consent']))
            ->assertInertia(fn ($page) => $page
                ->where('known.dentist', 'Dr. Arben Hoxha')
                ->has('treatments', 1)
                ->where('treatments.0.name.it', 'Impianto dentale')
                ->where('treatments.0.teeth', [16]));

        // The plan the patient accepted last wins over plans edited earlier.
        $old->forceFill(['accepted_at' => now()])->saveQuietly();

        $this->actingAs($this->user)
            ->get(route('forms.create', [$this->patient, 'consent']))
            ->assertInertia(fn ($page) => $page->where('treatments.0.name.en', 'Old treatment'));
    }

    public function test_the_form_completes_the_patients_record_but_never_overwrites_it(): void
    {
        $this->sign('medical_history', $this->medicalHistory(['phone' => '+39 000 000 0000']));

        $this->patient->refresh();
        $this->assertSame('1970-03-12', $this->patient->birth_date?->toDateString());
        $this->assertSame('+39 333 123 4567', $this->patient->phone);
    }

    public function test_a_signed_form_keeps_its_wording_when_the_texts_change(): void
    {
        $form = $this->sign('medical_history', $this->medicalHistory());

        Lang::addLines(['forms.medical_history' => ['title' => 'Nuovo titolo'] + trans('forms.medical_history', [], 'it')], 'it');
        $this->assertSame('Nuovo titolo', FormTemplate::document('medical_history', 'it')['title']);

        $this->actingAs($this->user)
            ->get(route('forms.show', $form))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('forms/Show')
                ->where('form.answers.details', 'Penicillina')
                ->where('documents.it.title', 'Questionario anamnestico')
                ->where('documents.en.title', 'Medical History Form'));
    }

    public function test_the_list_shows_the_clinics_forms_and_can_be_searched(): void
    {
        $this->sign('medical_history', $this->medicalHistory());
        $this->sign('consent', $this->consent());
        $this->patient = Patient::factory()->create(['clinic_id' => $this->user->clinic_id, 'first_name' => 'Jeremy', 'last_name' => 'Hastings']);
        $this->sign('consent', $this->consent());

        $this->actingAs($this->user)
            ->get(route('forms.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('forms/Index')->has('forms.data', 3)->has('patients', 2));

        $this->actingAs($this->user)
            ->get(route('forms.index', ['search' => 'marco ros']))
            ->assertInertia(fn ($page) => $page
                ->has('forms.data', 2)
                ->where('forms.data.0.patient.name', 'Marco Rossi'));
    }

    public function test_other_clinics_cannot_see_or_add_forms(): void
    {
        $form = $this->sign('consent', $this->consent());

        $stranger = User::factory()->create();
        app(CreateClinic::class)->handle($stranger, 'Another clinic');
        $stranger->refresh();

        $this->actingAs($stranger)->get(route('forms.create', [$this->patient, 'consent']))->assertForbidden();
        $this->actingAs($stranger)->postJson(route('forms.store', [$this->patient, 'consent']), $this->consent())->assertForbidden();
        $this->actingAs($stranger)->get(route('forms.show', $form))->assertForbidden();
        $this->actingAs($stranger)->delete(route('forms.destroy', $form))->assertForbidden();
        $this->actingAs($stranger)->get(route('forms.index'))->assertInertia(fn ($page) => $page->has('forms.data', 0));

        $this->assertModelExists($form);
    }

    public function test_forms_need_a_login_and_a_known_type(): void
    {
        $this->get(route('forms.create', [$this->patient, 'consent']))->assertRedirect(route('login'));
        // Logged out while the patient was writing: an error, so the page can keep the answers.
        $this->postJson(route('forms.store', [$this->patient, 'consent']), $this->consent())->assertUnauthorized();
        $this->actingAs($this->user)->get("/patients/{$this->patient->id}/forms/unknown")->assertNotFound();
    }

    public function test_a_form_can_be_deleted_and_goes_with_the_patient(): void
    {
        $form = $this->sign('consent', $this->consent());
        $this->actingAs($this->user)
            ->delete(route('forms.destroy', $form))
            ->assertRedirect(route('patients.show', $this->patient));
        $this->assertModelMissing($form);

        $form = $this->sign('consent', $this->consent());
        $this->actingAs($this->user)->delete(route('patients.destroy', $this->patient));
        $this->assertModelMissing($form);
    }

    public function test_the_forms_are_translated_in_every_language(): void
    {
        $english = require lang_path('en/forms.php');

        foreach (array_keys(Dental::LANGUAGES) as $language) {
            $texts = require lang_path("{$language}/forms.php");
            $this->assertSame($this->keys($english), $this->keys($texts), $language);

            foreach (FormTemplate::TYPES as $type) {
                $this->assertNotEmpty(FormTemplate::document($type, $language)['sections']);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $texts
     * @return list<string>
     */
    private function keys(array $texts): array
    {
        return array_keys(array_filter(Arr::dot($texts), fn ($text): bool => filled($text)));
    }
}
