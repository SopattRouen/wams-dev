<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasUuid;

class ExportConfigSetting extends Model
{
    use SoftDeletes, HasUuid;

    protected $table = 'export_config_setting';

    protected $fillable = [
        'name',
        'table_name',
        'table_fields',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'table_fields' => 'array',
        'is_active'    => 'boolean',
    ];
}