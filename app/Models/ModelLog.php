<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\HasUuid;

class ModelLog extends Model
{
    use HasFactory, HasUuid;

    protected $table = 'model_logs';

    public function getChangesAttribute($value)
    {
        return json_decode($value,true);
    }

    public function Actor():BelongsTo
    {
        return $this->belongsTo(User::class,'user_id');
    }
}
