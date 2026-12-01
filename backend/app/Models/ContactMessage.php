<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    public const TOPICS = [
        'general' => 'General question',
        'post' => 'Help posting an ad',
        'package' => 'Packages & payment',
        'request' => 'Find a property or vehicle for me',
        'report' => 'Report an ad or a scam',
    ];

    protected $fillable = ['topic', 'name', 'phone', 'listing_ref', 'message', 'status', 'ip'];

    public function topicLabel(): string
    {
        return self::TOPICS[$this->topic] ?? ucfirst($this->topic);
    }
}
