<?php

// Appointment reminder sent by SMS / WhatsApp. Placeholders: :name, :clinic, :date, :time, :phone, :address.
// Kept short on purpose: one SMS holds 160 characters; a longer reminder costs two SMS.

return [
    'default' => 'Gentile :name, promemoria appuntamento da :clinic: :date, ore :time. Per qualsiasi cosa: :phone.',
    'default_no_phone' => 'Gentile :name, promemoria appuntamento da :clinic: :date, ore :time. A presto!',
];
