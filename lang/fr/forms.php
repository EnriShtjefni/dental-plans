<?php

return [
    'medical_history' => [
        'title' => 'Questionnaire médical',
        'intro' => 'Veuillez remplir ce formulaire avant votre rendez-vous. Vos réponses nous aident à planifier un traitement sûr. Prévenez-nous si quelque chose change.',
        'sections' => [
            'details' => ['title' => 'Vos coordonnées'],
            'medicines' => ['title' => 'Médicaments et allergies'],
            'health' => [
                'title' => 'Votre santé',
                'text' => 'Êtes-vous, ou avez-vous été, concerné(e) par l\'un des points suivants ?',
            ],
            'declaration' => [
                'title' => 'Déclaration',
                'text' => 'Je confirme que ces informations sont exactes à ma connaissance. Je préviendrai le cabinet si ma santé ou mes médicaments changent.',
            ],
        ],
        'fields' => [
            'full_name' => 'Nom et prénom',
            'birth_date' => 'Date de naissance',
            'phone' => 'Numéro de téléphone',
            'gp' => 'Médecin traitant (nom et cabinet)',
            'medicines' => 'Prenez-vous des médicaments, y compris des inhalateurs, des anticoagulants ou des bisphosphonates ?',
            'allergies' => 'Avez-vous des allergies, par exemple à la pénicilline, au latex ou aux anesthésiques locaux ?',
            'details' => 'Si oui, merci de préciser',
            'heart' => 'Problèmes cardiaques, hypertension ou pacemaker',
            'diabetes' => 'Diabète',
            'breathing' => 'Asthme ou autres problèmes respiratoires',
            'epilepsy' => 'Épilepsie ou convulsions',
            'bleeding' => 'Trouble de la coagulation ou tendance aux bleus',
            'liver_kidney' => 'Problèmes de foie ou de reins',
            'infection' => 'Une maladie infectieuse dont nous devrions être informés',
            'cancer_treatment' => 'Radiothérapie ou chimiothérapie, en cours ou passée',
            'pregnancy' => 'Êtes-vous enceinte ou allaitez-vous ?',
            'smoking' => 'Fumez-vous ou vapotez-vous ?',
            'other' => 'Y a-t-il autre chose que nous devrions savoir ?',
            'patient_signature' => 'Signature du patient',
        ],
    ],

    'consent' => [
        'title' => 'Consentement aux soins dentaires',
        'intro' => 'Veuillez lire ce formulaire avec votre dentiste et poser toutes vos questions avant de signer.',
        'sections' => [
            'explained' => ['title' => 'Ce qui m\'a été expliqué'],
            'consent' => [
                'title' => 'Mon consentement',
                'text' => "J'ai pu poser des questions et les réponses me conviennent. Je comprends que je peux changer d'avis avant le début du traitement.\nJ'accepte le traitement décrit ci-dessus au cabinet.",
            ],
        ],
        'fields' => [
            'full_name' => 'Nom du patient',
            'birth_date' => 'Date de naissance',
            'dentist' => 'Dentiste',
            'treatment' => 'Traitement proposé',
            'involves' => 'En quoi consiste le traitement et pourquoi il est recommandé',
            'risks' => 'Les bénéfices attendus et les risques possibles',
            'options' => 'Les autres possibilités, y compris l\'absence de traitement',
            'cost' => 'Le coût estimé et le nombre de visites',
            'aftercare' => 'Comment prendre soin de moi après le traitement',
            'patient_signature' => 'Signature du patient',
            'dentist_signature' => 'Signature du dentiste',
        ],
    ],

    'yes' => 'Oui',
    'no' => 'Non',
    'date' => 'Date',

    'tablet' => [
        'language' => 'Langue',
        'sign_here' => 'Signez ici avec le doigt ou un stylet',
        'clear' => 'Effacer',
        'from_plan' => 'Repris de votre plan de traitement. Votre dentiste peut le modifier.',
        'save' => 'Enregistrer le formulaire',
        'saving' => 'Enregistrement…',
        'check_answers' => 'Il manque des réponses. Veuillez vérifier les champs marqués en rouge.',
        'not_saved' => 'Le formulaire n\'a pas pu être enregistré. Vos réponses sont toujours là : demandez de l\'aide à notre équipe, puis appuyez de nouveau sur le bouton.',
        'close' => 'Fermer',
        'close_confirm' => 'Fermer ce formulaire ? Vos réponses ne seront pas enregistrées.',
        'thank_you' => 'Merci, :name !',
        'saved' => 'Votre formulaire a été enregistré. Veuillez rendre la tablette à notre équipe.',
    ],

    'errors' => [
        'text' => 'Veuillez remplir ce champ.',
        'tel' => 'Veuillez vérifier le numéro de téléphone.',
        'date' => 'Veuillez indiquer votre date de naissance.',
        'long_text' => 'Veuillez indiquer les détails ici.',
        'yes_no' => 'Veuillez répondre par oui ou par non.',
        'check' => 'Demandez à votre dentiste de vous expliquer ce point avant de signer.',
        'signature' => 'Veuillez signer ici.',
    ],
];
