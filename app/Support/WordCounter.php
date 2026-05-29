<?php

namespace App\Support;

class WordCounter
{
    public static function count(?string $text): int
    {
        if (! $text) {
            return 0;
        }

        preg_match_all('/[\x{4e00}-\x{9fff}]|[A-Za-z0-9]+/u', $text, $matches);

        return count($matches[0]);
    }
}
