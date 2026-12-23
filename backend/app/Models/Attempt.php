<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attempt extends Model
{
    protected $fillable = [
        'sentence_id',
        'mode',
        'audio_path',
        'transcript',
        'score',
        'diff_json',
        'wpm',
    ];

    protected $casts = [
        'score' => 'float',
        'diff_json' => 'array',
        'wpm' => 'float',
    ];

    public function sentence(): BelongsTo
    {
        return $this->belongsTo(Sentence::class);
    }
}
