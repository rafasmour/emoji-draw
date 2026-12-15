<?php

namespace App\Models;

use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class Term extends Model
{
    /** @use HasFactory<TermFactory> */
    use HasFactory;

    public const DIFFICULTIES = ['easy', 'medium', 'hard'];

    public const CATEGORIES = [
        'animals', 'food', 'objects', 'nature', 'activities', 'places',
        'people', 'sports', 'entertainment', 'idioms', 'fantasy', 'misc',
    ];

    protected $connection = 'mongodb';

    protected $fillable = [
        'value',
        'difficulty',
        'category',
        'language',
    ];

    protected $casts = [
        'difficulty' => 'string',
        'category' => 'string',
        'language' => 'string',
    ];
}
