<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DbErrorLog extends Model
{
    protected $table = 'db_error_logs';

    public $timestamps = false;

    protected $fillable = [
        'trigger_name',
        'table_name',
        'operation',
        'record_id',
        'error_code',
        'severity',
        'error_message',
        'old_payload',
        'new_payload',
        'db_user',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
