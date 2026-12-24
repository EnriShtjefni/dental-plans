<?php

// Forms the patient fills in and signs on the clinic's tablet.
// The fields and their order are in App\Support\FormTemplate.

return [
    'medical_history' => [
        'title' => 'Medical History Form',
        'intro' => 'Please complete this form before your appointment. Your answers help us plan safe treatment. Tell us if anything changes.',
        'sections' => [
            'details' => ['title' => 'Your details'],
            'medicines' => ['title' => 'Medicines and allergies'],
            'health' => [
                'title' => 'Your health',
                'text' => 'Do you have, or have you had, any of the following?',
            ],
            'declaration' => [
                'title' => 'Declaration',
                'text' => 'I confirm this information is correct to the best of my knowledge. I will tell the practice if my health or medicines change.',
            ],
        ],
        'fields' => [
            'full_name' => 'Full name',
            'birth_date' => 'Date of birth',
            'phone' => 'Phone number',
            'gp' => 'GP name and surgery',
            'medicines' => 'Are you taking any medicines, including inhalers, blood thinners or bisphosphonates?',
            'allergies' => 'Do you have any allergies, for example to penicillin, latex or local anaesthetic?',
            'details' => 'If yes, please give details',
            'heart' => 'Heart problems, high blood pressure or a pacemaker',
            'diabetes' => 'Diabetes',
            'breathing' => 'Asthma or other breathing problems',
            'epilepsy' => 'Epilepsy or seizures',
            'bleeding' => 'A bleeding disorder or easy bruising',
            'liver_kidney' => 'Liver or kidney problems',
            'infection' => 'An infectious condition we should know about',
            'cancer_treatment' => 'Radiotherapy or chemotherapy, now or in the past',
            'pregnancy' => 'Are you pregnant or breastfeeding?',
            'smoking' => 'Do you smoke or vape?',
            'other' => 'Anything else we should know?',
            'patient_signature' => 'Patient signature',
        ],
    ],

    'consent' => [
        'title' => 'Consent to Dental Treatment',
        'intro' => 'Please read this form with your dentist and ask any questions before you sign.',
        'sections' => [
            'explained' => ['title' => 'What has been explained to me'],
            'consent' => [
                'title' => 'My consent',
                'text' => "I have had the chance to ask questions and I am happy with the answers. I understand that I can change my mind before treatment starts.\nI agree to the treatment described above at the practice.",
            ],
        ],
        'fields' => [
            'full_name' => 'Patient name',
            'birth_date' => 'Date of birth',
            'dentist' => 'Dentist',
            'treatment' => 'Proposed treatment',
            'involves' => 'What the treatment involves and why it is recommended',
            'risks' => 'The expected benefits and the possible risks',
            'options' => 'Other options, including having no treatment',
            'cost' => 'The estimated cost and number of visits',
            'aftercare' => 'How to look after myself after treatment',
            'patient_signature' => 'Patient signature',
            'dentist_signature' => 'Dentist signature',
        ],
    ],

    'yes' => 'Yes',
    'no' => 'No',
    'date' => 'Date',

    // Only shown while filling in, not part of the signed form.
    'tablet' => [
        'language' => 'Language',
        'sign_here' => 'Sign here with your finger or a pen',
        'clear' => 'Clear',
        'from_plan' => 'Taken from your treatment plan. Your dentist can change it.',
        'save' => 'Save form',
        'saving' => 'Saving…',
        'check_answers' => 'Some answers are missing. Please check the fields marked in red.',
        'not_saved' => 'The form could not be saved. Your answers are still here: please ask our team for help, then press the button again.',
        'close' => 'Close',
        'close_confirm' => 'Close this form? Your answers will not be saved.',
        'thank_you' => 'Thank you, :name!',
        'saved' => 'Your form has been saved. Please hand the tablet back to our team.',
    ],

    // One message per kind of field.
    'errors' => [
        'text' => 'Please fill in this field.',
        'tel' => 'Please check the phone number.',
        'date' => 'Please enter your date of birth.',
        'long_text' => 'Please write the details here.',
        'yes_no' => 'Please answer yes or no.',
        'check' => 'Please ask your dentist to explain this before you sign.',
        'signature' => 'Please sign here.',
    ],
];
