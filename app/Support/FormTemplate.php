<?php

namespace App\Support;

/**
 * The forms patients fill in and sign on the clinic's tablet: the fields of
 * each form, in order. The wording is in lang/{en,it,de,fr,sq}/forms.php.
 */
final class FormTemplate
{
    public const array TYPES = ['medical_history', 'consent'];

    /** Section → field → kind of answer. */
    private const array SECTIONS = [
        'medical_history' => [
            'details' => [
                'full_name' => 'text',
                'birth_date' => 'date',
                'phone' => 'tel',
                'gp' => 'text',
            ],
            'medicines' => [
                'medicines' => 'yes_no',
                'allergies' => 'yes_no',
                'details' => 'long_text',
            ],
            'health' => [
                'heart' => 'yes_no',
                'diabetes' => 'yes_no',
                'breathing' => 'yes_no',
                'epilepsy' => 'yes_no',
                'bleeding' => 'yes_no',
                'liver_kidney' => 'yes_no',
                'infection' => 'yes_no',
                'cancer_treatment' => 'yes_no',
                'pregnancy' => 'yes_no',
                'smoking' => 'yes_no',
                'other' => 'long_text',
            ],
            'declaration' => [
                'patient_signature' => 'signature',
            ],
        ],
        'consent' => [
            'treatment' => [
                'full_name' => 'text',
                'birth_date' => 'date',
                'dentist' => 'text',
                'treatment' => 'long_text',
            ],
            'explained' => [
                'involves' => 'check',
                'risks' => 'check',
                'options' => 'check',
                'cost' => 'check',
                'aftercare' => 'check',
            ],
            'consent' => [
                'patient_signature' => 'signature',
                'dentist_signature' => 'signature',
            ],
        ],
    ];

    /** Fields the patient may leave empty; every other field must be answered. */
    private const array OPTIONAL = ['phone', 'gp', 'details', 'other'];

    private const array RULES = [
        'text' => ['string', 'max:150'],
        'tel' => ['string', 'max:40'],
        'date' => ['date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
        'long_text' => ['string', 'max:5000'],
        'yes_no' => ['boolean'],
        'check' => ['accepted'],
        // An SVG path such as "M12 80Q14 82 16 90". The minimum length refuses a tap or a dot.
        'signature' => ['string', 'min:40', 'max:200000', 'regex:/^M[\d. MLQ]+$/'],
    ];

    /**
     * The form with its wording in one language, ready to show, fill in or keep.
     *
     * @return array<string, mixed>
     */
    public static function document(string $type, string $language): array
    {
        $texts = trans("forms.{$type}", [], $language);
        $sections = [];

        foreach (self::SECTIONS[$type] as $section => $fields) {
            $sections[] = [
                'title' => $texts['sections'][$section]['title'] ?? null,
                'text' => $texts['sections'][$section]['text'] ?? null,
                'fields' => array_map(fn (string $key, string $kind): array => [
                    'key' => $key,
                    'kind' => $kind,
                    'label' => $texts['fields'][$key],
                ], array_keys($fields), $fields),
            ];
        }

        return [
            'title' => $texts['title'],
            'intro' => $texts['intro'],
            'sections' => $sections,
            'yes' => trans('forms.yes', [], $language),
            'no' => trans('forms.no', [], $language),
            'date' => trans('forms.date', [], $language),
        ];
    }

    /**
     * The form in every language, by language code.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function documents(string $type): array
    {
        $languages = array_keys(Dental::LANGUAGES);

        return array_combine($languages, array_map(
            fn (string $language): array => self::document($type, $language),
            $languages,
        ));
    }

    /**
     * Validation rules, keyed "answers.{field}".
     *
     * @return array<string, list<string>>
     */
    public static function rules(string $type): array
    {
        $rules = [];

        foreach (self::fields($type) as $key => $kind) {
            $rules["answers.{$key}"] = [
                in_array($key, self::OPTIONAL, true) ? 'nullable' : 'required',
                ...self::RULES[$kind],
            ];
        }

        // "If yes, please give details."
        if ($type === 'medical_history') {
            array_unshift(
                $rules['answers.details'],
                'required_if_accepted:answers.medicines',
                'required_if_accepted:answers.allergies',
            );
        }

        return $rules;
    }

    /**
     * One message per field, in the language the patient is reading.
     *
     * @return array<string, string>
     */
    public static function messages(string $type, string $language): array
    {
        $messages = [];

        foreach (self::fields($type) as $key => $kind) {
            $messages["answers.{$key}"] = trans("forms.errors.{$kind}", [], $language);
        }

        return $messages;
    }

    /**
     * @return array<string, string> field → kind
     */
    private static function fields(string $type): array
    {
        return array_merge(...array_values(self::SECTIONS[$type]));
    }
}
