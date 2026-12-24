<?php

return [
    'medical_history' => [
        'title' => 'Questionario anamnestico',
        'intro' => 'Compila questo modulo prima dell\'appuntamento. Le tue risposte ci aiutano a pianificare cure sicure. Avvisaci se qualcosa cambia.',
        'sections' => [
            'details' => ['title' => 'I tuoi dati'],
            'medicines' => ['title' => 'Farmaci e allergie'],
            'health' => [
                'title' => 'La tua salute',
                'text' => 'Hai, o hai avuto in passato, una delle seguenti condizioni?',
            ],
            'declaration' => [
                'title' => 'Dichiarazione',
                'text' => 'Confermo che queste informazioni sono corrette per quanto a mia conoscenza. Avviserò lo studio se la mia salute o i miei farmaci cambiano.',
            ],
        ],
        'fields' => [
            'full_name' => 'Nome e cognome',
            'birth_date' => 'Data di nascita',
            'phone' => 'Numero di telefono',
            'gp' => 'Medico di base (nome e ambulatorio)',
            'medicines' => 'Assumi farmaci, compresi inalatori, anticoagulanti o bifosfonati?',
            'allergies' => 'Hai allergie, per esempio a penicillina, lattice o anestetici locali?',
            'details' => 'Se sì, indica i dettagli',
            'heart' => 'Problemi cardiaci, pressione alta o pacemaker',
            'diabetes' => 'Diabete',
            'breathing' => 'Asma o altri problemi respiratori',
            'epilepsy' => 'Epilessia o convulsioni',
            'bleeding' => 'Disturbi della coagulazione o comparsa facile di lividi',
            'liver_kidney' => 'Problemi al fegato o ai reni',
            'infection' => 'Una malattia infettiva di cui dovremmo essere informati',
            'cancer_treatment' => 'Radioterapia o chemioterapia, in corso o in passato',
            'pregnancy' => 'Sei in gravidanza o stai allattando?',
            'smoking' => 'Fumi o usi la sigaretta elettronica?',
            'other' => 'C\'è altro che dovremmo sapere?',
            'patient_signature' => 'Firma del paziente',
        ],
    ],

    'consent' => [
        'title' => 'Consenso al trattamento odontoiatrico',
        'intro' => 'Leggi questo modulo insieme al tuo dentista e fai tutte le domande che desideri prima di firmare.',
        'sections' => [
            'explained' => ['title' => 'Che cosa mi è stato spiegato'],
            'consent' => [
                'title' => 'Il mio consenso',
                'text' => "Ho avuto la possibilità di fare domande e sono soddisfatto/a delle risposte. So che posso cambiare idea prima dell'inizio del trattamento.\nAcconsento al trattamento sopra descritto presso lo studio.",
            ],
        ],
        'fields' => [
            'full_name' => 'Nome del paziente',
            'birth_date' => 'Data di nascita',
            'dentist' => 'Dentista',
            'treatment' => 'Trattamento proposto',
            'involves' => 'In che cosa consiste il trattamento e perché è consigliato',
            'risks' => 'I benefici attesi e i possibili rischi',
            'options' => 'Le alternative, compresa quella di non fare alcun trattamento',
            'cost' => 'Il costo stimato e il numero di visite',
            'aftercare' => 'Come prendermi cura di me dopo il trattamento',
            'patient_signature' => 'Firma del paziente',
            'dentist_signature' => 'Firma del dentista',
        ],
    ],

    'yes' => 'Sì',
    'no' => 'No',
    'date' => 'Data',

    'tablet' => [
        'language' => 'Lingua',
        'sign_here' => 'Firma qui con il dito o con la penna',
        'clear' => 'Cancella',
        'from_plan' => 'Ripreso dal tuo piano di trattamento. Il dentista può modificarlo.',
        'save' => 'Salva il modulo',
        'saving' => 'Salvataggio…',
        'check_answers' => 'Mancano alcune risposte. Controlla i campi segnati in rosso.',
        'not_saved' => 'Non è stato possibile salvare il modulo. Le tue risposte sono ancora qui: chiedi aiuto al nostro personale e poi premi di nuovo il pulsante.',
        'close' => 'Chiudi',
        'close_confirm' => 'Chiudere il modulo? Le tue risposte non saranno salvate.',
        'thank_you' => 'Grazie, :name!',
        'saved' => 'Il modulo è stato salvato. Restituisci il tablet al nostro personale.',
    ],

    'errors' => [
        'text' => 'Compila questo campo.',
        'tel' => 'Controlla il numero di telefono.',
        'date' => 'Inserisci la data di nascita.',
        'long_text' => 'Scrivi qui i dettagli.',
        'yes_no' => 'Rispondi sì o no.',
        'check' => 'Chiedi al dentista di spiegarti questo punto prima di firmare.',
        'signature' => 'Firma qui.',
    ],
];
