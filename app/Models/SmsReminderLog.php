<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsReminderLog extends Model
{
    protected $fillable = ['segment', 'sent_at'];

    public function remindable()
    {
        return $this->morphTo();
    }
}
