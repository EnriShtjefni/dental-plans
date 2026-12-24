<?php

return [
    'medical_history' => [
        'title' => 'Formulari i historisë mjekësore',
        'intro' => 'Ju lutemi plotësoni këtë formular para takimit tuaj. Përgjigjet tuaja na ndihmojnë të planifikojmë një trajtim të sigurt. Na njoftoni nëse ndryshon diçka.',
        'sections' => [
            'details' => ['title' => 'Të dhënat tuaja'],
            'medicines' => ['title' => 'Ilaçet dhe alergjitë'],
            'health' => [
                'title' => 'Shëndeti juaj',
                'text' => 'A keni, ose keni pasur, ndonjë nga të mëposhtmet?',
            ],
            'declaration' => [
                'title' => 'Deklaratë',
                'text' => 'Konfirmoj se ky informacion është i saktë me sa di unë. Do ta njoftoj klinikën nëse ndryshon shëndeti im ose ilaçet që marr.',
            ],
        ],
        'fields' => [
            'full_name' => 'Emri dhe mbiemri',
            'birth_date' => 'Datëlindja',
            'phone' => 'Numri i telefonit',
            'gp' => 'Mjeku i familjes (emri dhe qendra shëndetësore)',
            'medicines' => 'A merrni ilaçe, përfshirë inhalatorë, hollues gjaku ose bifosfonate?',
            'allergies' => 'A keni alergji, për shembull ndaj penicilinës, lateksit ose anestezisë lokale?',
            'details' => 'Nëse po, ju lutemi jepni hollësi',
            'heart' => 'Probleme me zemrën, tension i lartë ose pacemaker',
            'diabetes' => 'Diabet',
            'breathing' => 'Astmë ose probleme të tjera të frymëmarrjes',
            'epilepsy' => 'Epilepsi ose konvulsione',
            'bleeding' => 'Çrregullim i koagulimit të gjakut ose mavijosje e lehtë',
            'liver_kidney' => 'Probleme me mëlçinë ose veshkat',
            'infection' => 'Një sëmundje infektive për të cilën duhet të dimë',
            'cancer_treatment' => 'Radioterapi ose kimioterapi, tani ose në të kaluarën',
            'pregnancy' => 'A jeni shtatzënë ose me fëmijë në gji?',
            'smoking' => 'A pini duhan ose cigare elektronike?',
            'other' => 'A ka diçka tjetër që duhet të dimë?',
            'patient_signature' => 'Nënshkrimi i pacientit',
        ],
    ],

    'consent' => [
        'title' => 'Pëlqimi për trajtim dentar',
        'intro' => 'Ju lutemi lexojeni këtë formular së bashku me dentistin tuaj dhe bëni çdo pyetje para se të nënshkruani.',
        'sections' => [
            'explained' => ['title' => 'Çfarë më është shpjeguar'],
            'consent' => [
                'title' => 'Pëlqimi im',
                'text' => "Kam pasur mundësinë të bëj pyetje dhe jam i/e kënaqur me përgjigjet. E kuptoj që mund të ndryshoj mendje para fillimit të trajtimit.\nJam dakord me trajtimin e përshkruar më sipër në klinikë.",
            ],
        ],
        'fields' => [
            'full_name' => 'Emri i pacientit',
            'birth_date' => 'Datëlindja',
            'dentist' => 'Dentisti',
            'treatment' => 'Trajtimi i propozuar',
            'involves' => 'Çfarë përfshin trajtimi dhe pse rekomandohet',
            'risks' => 'Përfitimet e pritshme dhe rreziqet e mundshme',
            'options' => 'Mundësitë e tjera, përfshirë mosbërjen e asnjë trajtimi',
            'cost' => 'Kostoja e përafërt dhe numri i vizitave',
            'aftercare' => 'Si të kujdesem për veten pas trajtimit',
            'patient_signature' => 'Nënshkrimi i pacientit',
            'dentist_signature' => 'Nënshkrimi i dentistit',
        ],
    ],

    'yes' => 'Po',
    'no' => 'Jo',
    'date' => 'Data',

    'tablet' => [
        'language' => 'Gjuha',
        'sign_here' => 'Nënshkruani këtu me gisht ose me stilolaps',
        'clear' => 'Fshi',
        'from_plan' => 'Marrë nga plani juaj i trajtimit. Dentisti juaj mund ta ndryshojë.',
        'save' => 'Ruaj formularin',
        'saving' => 'Po ruhet…',
        'check_answers' => 'Mungojnë disa përgjigje. Ju lutemi kontrolloni fushat e shënuara me të kuqe.',
        'not_saved' => 'Formulari nuk u ruajt. Përgjigjet tuaja janë ende këtu: ju lutemi kërkoni ndihmë nga stafi ynë dhe pastaj shtypni përsëri butonin.',
        'close' => 'Mbyll',
        'close_confirm' => 'Ta mbyllim formularin? Përgjigjet tuaja nuk do të ruhen.',
        'thank_you' => 'Faleminderit, :name!',
        'saved' => 'Formulari juaj u ruajt. Ju lutemi ia ktheni tabletin stafit tonë.',
    ],

    'errors' => [
        'text' => 'Ju lutemi plotësoni këtë fushë.',
        'tel' => 'Ju lutemi kontrolloni numrin e telefonit.',
        'date' => 'Ju lutemi shkruani datëlindjen.',
        'long_text' => 'Ju lutemi shkruani hollësitë këtu.',
        'yes_no' => 'Ju lutemi përgjigjuni po ose jo.',
        'check' => 'Kërkojini dentistit t\'jua shpjegojë këtë para se të nënshkruani.',
        'signature' => 'Ju lutemi nënshkruani këtu.',
    ],
];
