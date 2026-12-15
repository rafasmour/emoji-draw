<?php

namespace Database\Factories;

use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Term>
 */
class TermFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'value' => fake()->randomElement([
                'cat', 'dog', 'fish', 'elephant', 'penguin', 'butterfly',
                'pizza', 'cake', 'ice cream', 'hot dog',
                'house', 'bicycle', 'umbrella', 'lighthouse', 'candle',
                'rainbow', 'volcano', 'waterfall', 'snowman',
                'fire truck', 'pirate ship', 'treasure chest', 'haunted house', 'hot air balloon',
            ]),
            'difficulty' => fake()->randomElement(Term::DIFFICULTIES),
            'category' => fake()->randomElement(Term::CATEGORIES),
            'language' => 'EN',
        ];
    }
}
