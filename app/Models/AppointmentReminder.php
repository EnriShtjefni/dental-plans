<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One reminder message for an appointment.
 *
 * @property int $id
 * @property int $appointment_id
 * @property Carbon $send_at
 * @property string $status pending|sending|sent|failed|skipped
 * @property string|null $channel
 * @property string|null $to
 * @property string|null $message
 * @property string|null $provider_id
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Appointment $appointment
 */
#[Fillable(['send_at', 'status', 'channel', 'to', 'message', 'provider_id', 'error', 'sent_at'])]
class AppointmentReminder extends Model
{
    protected function casts(): array
    {
        return [
            'send_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
