<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Generation extends Model
{
    protected $fillable = [
        'target_id',
        'llm_model',
        'prompt',
        'response_json',
        'status',
    ];

    protected $casts = [
        'response_json' => 'array',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class);
    }
}
