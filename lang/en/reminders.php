<?php

// Appointment reminder sent by SMS / WhatsApp. Placeholders: :name, :clinic, :date, :time, :phone, :address.
// Kept short on purpose: one SMS holds 160 characters; a longer reminder costs two SMS.

return [
    'default' => 'Hi :name, reminder: appointment at :clinic on :date at :time. For anything, call :phone.',
    'default_no_phone' => 'Hi :name, reminder: appointment at :clinic on :date at :time. See you soon!',
];
