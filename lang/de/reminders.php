<?php

// Appointment reminder sent by SMS / WhatsApp. Placeholders: :name, :clinic, :date, :time, :phone, :address.
// Kept short on purpose: one SMS holds 160 characters; a longer reminder costs two SMS.

return [
    'default' => 'Hallo :name, Erinnerung an Ihren Termin bei :clinic am :date um :time Uhr. Bei Fragen: :phone.',
    'default_no_phone' => 'Hallo :name, Erinnerung an Ihren Termin bei :clinic am :date um :time Uhr. Bis bald!',
];
