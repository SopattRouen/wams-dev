<?php

namespace App\Models\Address;

use Illuminate\Database\Eloquent\Model;

// Cambodia's address list (read-only, loaded by migration 000024).
class Commune extends Model
{
    protected $table = 'communes';

    public $timestamps = false;

    protected $guarded = [];
}
