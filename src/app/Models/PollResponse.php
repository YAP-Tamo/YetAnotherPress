<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PollResponse extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'poll_id',
        'lang',
        'voter_hash',
        'respondent_name',
        'answers_json',
        'created_at',
    ];

    protected $casts = [
        'answers_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }
}
