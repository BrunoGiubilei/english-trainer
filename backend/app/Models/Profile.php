<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = [
        'name',
        'headline',
        'location',
        'years_experience',
        'english_level',
        'personal_intro',
    ];

    protected $casts = [
        'years_experience' => 'integer',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([]);
    }
}
