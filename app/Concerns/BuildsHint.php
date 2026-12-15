<?php

namespace App\Concerns;

trait BuildsHint
{
    protected function buildHint(string $term, int $revealed): string
    {
        $letterIndex = 0;
        $result = '';
        foreach (mb_str_split($term) as $char) {
            if ($char === ' ') {
                $result .= '  ';
            } else {
                $letterIndex++;
                $result .= ($letterIndex <= $revealed ? $char : '_').' ';
            }
        }

        return rtrim($result);
    }

    /** Hints stop at half of the letters (rounded down) so the phrase is never given away. */
    protected function maxHintReveals(string $term): int
    {
        return intdiv(mb_strlen(str_replace(' ', '', $term)), 2);
    }
}
