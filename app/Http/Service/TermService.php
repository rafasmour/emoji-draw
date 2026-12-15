<?php

namespace App\Http\Service;

use App\Contracts\TermServiceInterface;
use App\DataObjects\RoomSettings;
use App\Models\Term;
use MongoDB\Collection;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TermService implements TermServiceInterface
{
    public function random(RoomSettings $settings, array $exclude = []): string
    {
        $language = ['language' => strtoupper($settings->language)];
        $difficulty = ['difficulty' => $settings->difficulty];
        $categories = $settings->categories === [] ? [] : ['category' => ['$in' => array_values($settings->categories)]];
        $unused = ['value' => ['$nin' => array_values($exclude)]];

        // Most specific first; each step drops the filter that matters least.
        $filters = [
            [...$language, ...$difficulty, ...$categories, ...$unused],
            [...$language, ...$difficulty, ...$unused],
            [...$language, ...$unused],
            $language,
            [],
        ];

        foreach (array_unique($filters, SORT_REGULAR) as $filter) {
            $term = $this->sample($filter);

            if ($term !== null) {
                return $term;
            }
        }

        throw new HttpException(503, 'No terms to play with. Seed them with the TermSeeder.');
    }

    /**
     * One random matching term in a single round trip ($sample), or null when none match.
     *
     * @param  array<string, mixed>  $filter
     */
    private function sample(array $filter): ?string
    {
        return Term::raw(fn (Collection $terms) => $terms->aggregate([
            ['$match' => (object) $filter],
            ['$sample' => ['size' => 1]],
            ['$project' => ['value' => 1]],
        ]))->first()?->value;
    }
}
