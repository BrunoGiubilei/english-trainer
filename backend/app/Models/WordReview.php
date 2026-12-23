<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WordReview extends Model
{
    protected $fillable = ['word_id', 'ease', 'interval_days', 'due_at', 'lapses'];

    protected $casts = [
        'ease' => 'float',
        'due_at' => 'datetime',
    ];

    public function word(): BelongsTo
    {
        return $this->belongsTo(Word::class);
    }
}
