<?php

namespace App\Models\Auth;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasUuid;

class EmailOtp extends Model
{
    use HasUuid;

    protected $table = 'email_otps';

    const PURPOSE_REGISTER = 'register';
    const PURPOSE_RESET_PASSWORD = 'reset_password';

    protected $fillable = [
        'email',
        'code',
        'purpose',
        'expires_at',
        'consumed_at',
        'attempts',
    ];

    protected $casts = [
        'expires_at'  => 'datetime',
        'consumed_at' => 'datetime',
    ];
}
