<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Word extends Model
{
    protected $fillable = ['term', 'translation_pt', 'tech_tag', 'phonetic', 'source', 'is_archived'];

    protected $casts = [
        'is_archived' => 'boolean',
    ];

    public function review(): HasOne
    {
        return $this->hasOne(WordReview::class);
    }
}
