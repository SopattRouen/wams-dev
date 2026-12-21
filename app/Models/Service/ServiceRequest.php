<?php

namespace App\Models\Service;

use App\Models\Customer\Connection;
use App\Models\Customer\Customer;
use App\Models\Master\Employee;
use App\Traits\BelongsToBranch;
use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceRequest extends Model
{
    use HasFactory, HasUuid, LogsActivity, BelongsToBranch;

    protected $table = 'service_requests';

    protected $fillable = [
        'branch_id',
        'ticket_number',
        'customer_id',
        'connection_id',
        'request_type',
        'description',
        'status',
        'assigned_to',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function connection()
    {
        return $this->belongsTo(Connection::class);
    }

    public function assignee()
    {
        return $this->belongsTo(Employee::class, 'assigned_to');
    }
}
