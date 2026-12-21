<?php

namespace App\Models\Address;

use Illuminate\Database\Eloquent\Model;

// Cambodia's address list (read-only, loaded by migration 000024).
class Province extends Model
{
    protected $table = 'provinces';

    public $timestamps = false;

    protected $guarded = [];
}
