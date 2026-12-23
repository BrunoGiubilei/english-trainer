<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Target extends Model
{
    protected $fillable = [
        'title',
        'company',
        'job_description',
        'technologies',
        'base_text',
        'status',
    ];

    protected $casts = [
        'technologies' => 'array',
    ];

    public function texts(): HasMany
    {
        return $this->hasMany(Text::class);
    }
}
