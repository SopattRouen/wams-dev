<?php

namespace App\Models\Auth;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use App\Traits\HasUuid;

class UserRole extends Model
{
    use HasFactory, Notifiable, LogsActivity, HasUuid;

    public $timestamps = false;

    protected $table = 'user_role';

    protected $fillable = [
        'role_id',
        'user_id',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}
