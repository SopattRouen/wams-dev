<?php

namespace App\Models\Auth;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use App\Traits\HasUuid;

class Config extends Model
{
    use HasFactory, Notifiable, LogsActivity, HasUuid;

    protected $table = 'config';

    protected $fillable = [
        'key',
        'value',
        'desctiption'
    ];

    protected function casts(): array
    {
        return [
            'value'         => 'json',
        ];
    }
}
