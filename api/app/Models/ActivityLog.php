<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasUuid;

class ActivityLog extends Model
{
    use HasUuid;

    protected $fillable = [
        'user_id',
        'method',
        'url',
        'request_data',
        'response_data',
        'ip',
        'user_agent',
        'response_status'
    ];

    protected $casts = [
        'request_data' => 'array',
        'response_data' => 'array',
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }
}
