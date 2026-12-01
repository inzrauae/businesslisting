<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Every email / SMS the site sends (login codes are masked). */
class NotificationLog extends Model
{
    protected $fillable = ['channel', 'to', 'subject', 'message', 'driver', 'status', 'response'];
}
