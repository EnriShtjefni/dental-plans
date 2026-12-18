<?php

// Appointment reminder sent by SMS / WhatsApp. Placeholders: :name, :clinic, :date, :time, :phone, :address.
// Kept short on purpose: one SMS holds 160 characters; a longer reminder costs two SMS.

return [
    'default' => 'Bonjour :name, rappel : rendez-vous chez :clinic le :date à :time. Pour toute question : :phone.',
    'default_no_phone' => 'Bonjour :name, rappel : rendez-vous chez :clinic le :date à :time. À bientôt !',
];
