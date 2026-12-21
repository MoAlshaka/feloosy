<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlertDispatch extends Model
{
    protected $fillable = ['user_id', 'dedupe_key', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];
}
