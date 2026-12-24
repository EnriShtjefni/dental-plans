<?php

namespace App\Http\Requests;

use App\Support\Dental;
use App\Support\FormTemplate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A form filled in and signed on the tablet.
 */
class PatientFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('patient'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'language' => ['required', Rule::in(array_keys(Dental::LANGUAGES))],
            ...FormTemplate::rules($this->route('type')),
        ];
    }

    /**
     * The patient reads these, so they are in the language of the form.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $language = $this->input('language');

        return FormTemplate::messages(
            $this->route('type'),
            in_array($language, array_keys(Dental::LANGUAGES), true) ? $language : 'en',
        );
    }
}
