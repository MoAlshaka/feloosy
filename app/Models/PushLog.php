<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushLog extends Model
{
    protected $table = 'push_log';

    protected $fillable = ['user_id', 'driver', 'title', 'body', 'data', 'status', 'error', 'sent_at'];

    protected $casts = ['data' => 'array', 'sent_at' => 'datetime'];
}
