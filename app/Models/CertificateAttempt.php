<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CertificateAttempt extends Model
{
    protected $fillable = [
        'psa_id', 'psa_id_normalized', 'attendee_name', 'action', 'status', 'failure_stage',
    ];
}
