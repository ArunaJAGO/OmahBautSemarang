<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppErrorLog extends Model
{
    protected $table = 'ob_app_error_logs';

    protected $fillable = [
        'level',
        'http_method',
        'endpoint',
        'status_code',
        'exception_class',
        'message',
        'file_path',
        'line_number',
        'stack_trace',
        'ip_address',
        'user_agent',
        'user_id',
        'context',
        'logged_at',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'line_number' => 'integer',
            'user_id' => 'integer',
            'context' => 'array',
            'logged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
