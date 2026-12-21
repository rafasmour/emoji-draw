<?php

namespace Database\Seeders;

use App\Models\Term;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class TermSeeder extends Seeder
{
    /**
     * Sync the terms collection with database/data/terms.en.json. Safe to run on every deploy.
     */
    public function run(): void
    {
        $terms = collect(json_decode(File::get(database_path('data/terms.en.json')), true, flags: JSON_THROW_ON_ERROR));

        // Rows from the old inline seeder have no language. All of those phrases are in the JSON, so replace them.
        Term::query()->whereNull('language')->delete();

        Term::query()->upsert($terms->all(), ['value', 'language'], ['difficulty', 'category']);

        // The JSON is the source of truth: drop phrases that were removed or respelled there.
        foreach ($terms->groupBy('language') as $language => $rows) {
            Term::query()->where('language', $language)->whereNotIn('value', $rows->pluck('value')->all())->delete();
        }
    }
}
