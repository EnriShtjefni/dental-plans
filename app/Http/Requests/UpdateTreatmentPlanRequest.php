<?php

namespace App\Http\Requests;

use App\Models\TreatmentVisit;
use App\Support\Dental;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The full plan sent by the editor's autosave.
 */
class UpdateTreatmentPlanRequest extends FormRequest
{
    /**
     * Checked before validation, so other clinics get 403 and not validation details.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('plan'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $clinicId = $this->user()->clinic_id;
        $surface = Rule::in(Dental::SURFACES);

        return [
            'title' => ['nullable', 'string', 'max:150'],
            'language' => ['required', Rule::in(array_keys(Dental::LANGUAGES))],
            'currency' => ['required', Rule::in(array_keys(Dental::CURRENCIES))],
            'dentist_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('clinic_id', $clinicId)],
            'valid_until' => ['nullable', 'date'],
            'xray_taken_at' => ['nullable', 'date'],
            'is_preliminary' => ['required', 'boolean'],
            'patient_note' => ['nullable', 'string', 'max:5000'],
            'discount_type' => ['required', Rule::in(['amount', 'percent'])],
            'discount_value' => ['required', 'numeric', 'min:0', 'max:10000000'],

            'chart' => ['present', 'array'],
            'chart.*' => ['array'],
            'chart.*.conditions' => ['present', 'array'],
            'chart.*.conditions.*' => [Rule::in(Dental::CONDITIONS)],
            'chart.*.caries' => ['sometimes', 'array'],
            'chart.*.caries.*' => [$surface],
            'chart.*.filling' => ['sometimes', 'array'],
            'chart.*.filling.*' => [$surface],
            'chart.*.note' => ['nullable', 'string', 'max:300'],

            'visits' => ['required', 'array', 'min:1', 'max:12'],
            'visits.*.id' => ['required', 'uuid', 'distinct'],
            'visits.*.title' => ['nullable', 'string', 'max:100'],
            'visits.*.stay_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'visits.*.wait_value' => ['nullable', 'integer', 'min:0', 'max:120'],
            'visits.*.wait_unit' => ['required', Rule::in(TreatmentVisit::WAIT_UNITS)],
            'visits.*.notes' => ['nullable', 'string', 'max:2000'],
            'visits.*.items' => ['present', 'array', 'max:200'],
            'visits.*.items.*.id' => ['required', 'uuid', 'distinct'],
            'visits.*.items.*.procedure_id' => ['nullable', 'integer', Rule::exists('procedures', 'id')->where('clinic_id', $clinicId)],
            'visits.*.items.*.name' => ['required', 'array', 'min:1'],
            'visits.*.items.*.name.*' => ['nullable', 'string', 'max:150'],
            'visits.*.items.*.category' => ['nullable', Rule::in(Dental::CATEGORIES)],
            'visits.*.items.*.unit' => ['required', Rule::in(Dental::UNITS)],
            'visits.*.items.*.visual' => ['required', Rule::in(Dental::VISUALS)],
            'visits.*.items.*.teeth' => ['present', 'array', 'max:32'],
            'visits.*.items.*.teeth.*' => ['integer', Rule::in(Dental::teeth())],
            'visits.*.items.*.surfaces' => ['present', 'array'],
            'visits.*.items.*.surfaces.*' => [$surface],
            'visits.*.items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'visits.*.items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'visits.*.items.*.note' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * The chart with unknown teeth removed and empty teeth dropped.
     *
     * @return array<int, array<string, mixed>>
     */
    public function chart(): array
    {
        $valid = Dental::teeth();
        $chart = [];

        foreach ($this->validated('chart') as $tooth => $record) {
            if (! in_array((int) $tooth, $valid, true)) {
                continue;
            }

            $clean = array_filter([
                'conditions' => array_values(array_unique($record['conditions'] ?? [])),
                'caries' => array_values(array_unique($record['caries'] ?? [])),
                'filling' => array_values(array_unique($record['filling'] ?? [])),
                'note' => $record['note'] ?? null,
            ], fn ($value): bool => filled($value));

            if ($clean !== []) {
                $chart[(int) $tooth] = $clean + ['conditions' => []];
            }
        }

        return $chart;
    }
}
