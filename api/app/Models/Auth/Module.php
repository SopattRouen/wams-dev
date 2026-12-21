<?php

namespace App\Models\Auth;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use App\Traits\HasUuid;

class Module extends Model
{
    use HasFactory, Notifiable, LogsActivity, HasUuid;

    protected $table = 'modules';

    protected $fillable = [
        'name',
        'is_active'
    ];

    protected function casts(): array
    {
        return [
            'is_active'         => 'boolean',
        ];
    }

    public function permissions()
    {
        return $this->hasMany(Permission::class);
    }
}
