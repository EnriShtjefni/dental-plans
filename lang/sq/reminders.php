<?php

// Appointment reminder sent by SMS / WhatsApp. Placeholders: :name, :clinic, :date, :time, :phone, :address.
// Kept short on purpose: one SMS holds 160 characters; a longer reminder costs two SMS.

return [
    'default' => 'Përshëndetje :name, ju kujtojmë takimin në :clinic, :date në orën :time. Për çdo gjë: :phone.',
    'default_no_phone' => 'Përshëndetje :name, ju kujtojmë takimin në :clinic, :date në orën :time. Shihemi së shpejti!',
];
