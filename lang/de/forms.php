<?php

return [
    'medical_history' => [
        'title' => 'Anamnesebogen',
        'intro' => 'Bitte füllen Sie dieses Formular vor Ihrem Termin aus. Ihre Antworten helfen uns, Ihre Behandlung sicher zu planen. Bitte teilen Sie uns mit, wenn sich etwas ändert.',
        'sections' => [
            'details' => ['title' => 'Ihre Angaben'],
            'medicines' => ['title' => 'Medikamente und Allergien'],
            'health' => [
                'title' => 'Ihre Gesundheit',
                'text' => 'Trifft oder traf einer der folgenden Punkte auf Sie zu?',
            ],
            'declaration' => [
                'title' => 'Erklärung',
                'text' => 'Ich bestätige, dass diese Angaben nach bestem Wissen richtig sind. Ich informiere die Praxis, wenn sich mein Gesundheitszustand oder meine Medikamente ändern.',
            ],
        ],
        'fields' => [
            'full_name' => 'Vor- und Nachname',
            'birth_date' => 'Geburtsdatum',
            'phone' => 'Telefonnummer',
            'gp' => 'Hausarzt (Name und Praxis)',
            'medicines' => 'Nehmen Sie Medikamente ein, auch Inhalatoren, Blutverdünner oder Bisphosphonate?',
            'allergies' => 'Haben Sie Allergien, zum Beispiel gegen Penicillin, Latex oder örtliche Betäubungsmittel?',
            'details' => 'Falls ja, bitte genauer angeben',
            'heart' => 'Herzprobleme, Bluthochdruck oder ein Herzschrittmacher',
            'diabetes' => 'Diabetes',
            'breathing' => 'Asthma oder andere Atemprobleme',
            'epilepsy' => 'Epilepsie oder Krampfanfälle',
            'bleeding' => 'Eine Blutgerinnungsstörung oder Neigung zu blauen Flecken',
            'liver_kidney' => 'Leber- oder Nierenprobleme',
            'infection' => 'Eine ansteckende Krankheit, von der wir wissen sollten',
            'cancer_treatment' => 'Strahlen- oder Chemotherapie, aktuell oder früher',
            'pregnancy' => 'Sind Sie schwanger oder stillen Sie?',
            'smoking' => 'Rauchen oder dampfen Sie?',
            'other' => 'Gibt es noch etwas, das wir wissen sollten?',
            'patient_signature' => 'Unterschrift Patient/in',
        ],
    ],

    'consent' => [
        'title' => 'Einwilligung in die zahnärztliche Behandlung',
        'intro' => 'Bitte lesen Sie dieses Formular gemeinsam mit Ihrem Zahnarzt und stellen Sie alle Fragen, bevor Sie unterschreiben.',
        'sections' => [
            'explained' => ['title' => 'Was mir erklärt wurde'],
            'consent' => [
                'title' => 'Meine Einwilligung',
                'text' => "Ich hatte Gelegenheit, Fragen zu stellen, und bin mit den Antworten zufrieden. Mir ist bekannt, dass ich meine Entscheidung vor Beginn der Behandlung ändern kann.\nIch stimme der oben beschriebenen Behandlung in der Praxis zu.",
            ],
        ],
        'fields' => [
            'full_name' => 'Name Patient/in',
            'birth_date' => 'Geburtsdatum',
            'dentist' => 'Zahnarzt/Zahnärztin',
            'treatment' => 'Vorgeschlagene Behandlung',
            'involves' => 'Was die Behandlung umfasst und warum sie empfohlen wird',
            'risks' => 'Der erwartete Nutzen und die möglichen Risiken',
            'options' => 'Andere Möglichkeiten, auch der Verzicht auf eine Behandlung',
            'cost' => 'Die voraussichtlichen Kosten und die Anzahl der Besuche',
            'aftercare' => 'Was ich nach der Behandlung beachten soll',
            'patient_signature' => 'Unterschrift Patient/in',
            'dentist_signature' => 'Unterschrift Zahnarzt/Zahnärztin',
        ],
    ],

    'yes' => 'Ja',
    'no' => 'Nein',
    'date' => 'Datum',

    'tablet' => [
        'language' => 'Sprache',
        'sign_here' => 'Hier mit dem Finger oder Stift unterschreiben',
        'clear' => 'Löschen',
        'from_plan' => 'Aus Ihrem Behandlungsplan übernommen. Ihr Zahnarzt kann den Text ändern.',
        'save' => 'Formular speichern',
        'saving' => 'Wird gespeichert…',
        'check_answers' => 'Einige Angaben fehlen. Bitte prüfen Sie die rot markierten Felder.',
        'not_saved' => 'Das Formular konnte nicht gespeichert werden. Ihre Antworten sind noch da: Bitte wenden Sie sich an unser Team und drücken Sie dann erneut auf die Schaltfläche.',
        'close' => 'Schließen',
        'close_confirm' => 'Formular schließen? Ihre Antworten werden nicht gespeichert.',
        'thank_you' => 'Vielen Dank, :name!',
        'saved' => 'Ihr Formular wurde gespeichert. Bitte geben Sie das Tablet an unser Team zurück.',
    ],

    'errors' => [
        'text' => 'Bitte füllen Sie dieses Feld aus.',
        'tel' => 'Bitte prüfen Sie die Telefonnummer.',
        'date' => 'Bitte geben Sie Ihr Geburtsdatum ein.',
        'long_text' => 'Bitte tragen Sie hier die Einzelheiten ein.',
        'yes_no' => 'Bitte antworten Sie mit Ja oder Nein.',
        'check' => 'Bitte lassen Sie sich diesen Punkt vor der Unterschrift von Ihrem Zahnarzt erklären.',
        'signature' => 'Bitte hier unterschreiben.',
    ],
];
