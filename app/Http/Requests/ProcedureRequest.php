<?php

namespace App\Http\Requests;

use App\Support\Dental;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcedureRequest extends FormRequest
{
    public function authorize(): bool
    {
        $procedure = $this->route('procedure');

        return $procedure === null || $this->user()->can('update', $procedure);
    }

    /**
     * Creating needs every field; updating may send only the changed ones
     * (for example just the price from the price-list table).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'category' => [$required, Rule::in(Dental::CATEGORIES)],
            'name' => [$required, 'array'],
            'name.en' => ['required_with:name', 'string', 'max:150'],
            'name.*' => ['nullable', 'string', 'max:150'],
            'price' => [$required, 'numeric', 'min:0', 'max:1000000'],
            'unit' => [$required, Rule::in(Dental::UNITS)],
            'visual' => [$required, Rule::in(Dental::VISUALS)],
            'video_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function procedureData(): array
    {
        $data = $this->validated();

        if (isset($data['name'])) {
            $data['name'] = array_filter(
                array_intersect_key($data['name'], Dental::LANGUAGES),
                fn ($value): bool => filled($value),
            );
        }

        return $data;
    }
}
