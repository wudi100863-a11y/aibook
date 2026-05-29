<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\NovelProject;

class ChapterIntentResolver
{
    public function resolve(NovelProject $project, string $instruction, ?Chapter $current = null): ?Chapter
    {
        $index = $this->requestedChapterIndex($instruction);
        if ($index === null) {
            return $current;
        }

        $chapter = $project->chapters()
            ->where('position', $index)
            ->first();

        if ($chapter) {
            return $chapter;
        }

        return $project->chapters()
            ->get()
            ->first(fn (Chapter $chapter): bool => str_contains($chapter->title, "第{$index}章")
                || str_contains($chapter->title, $this->chineseChapterLabel($index)));
    }

    public function requestedChapterIndex(string $instruction): ?int
    {
        if (preg_match('/第\s*(\d{1,3})\s*[章节回]/u', $instruction, $match)) {
            return max(1, (int) $match[1]);
        }

        if (preg_match('/第\s*([一二三四五六七八九十]{1,4})\s*[章节回]/u', $instruction, $match)) {
            return $this->chineseNumberToInt($match[1]);
        }

        return null;
    }

    private function chineseNumberToInt(string $value): ?int
    {
        $digits = [
            '一' => 1,
            '二' => 2,
            '三' => 3,
            '四' => 4,
            '五' => 5,
            '六' => 6,
            '七' => 7,
            '八' => 8,
            '九' => 9,
            '十' => 10,
        ];

        if ($value === '十') {
            return 10;
        }

        if (str_contains($value, '十')) {
            [$left, $right] = array_pad(explode('十', $value, 2), 2, '');
            $tens = $left === '' ? 1 : ($digits[$left] ?? 0);
            $ones = $right === '' ? 0 : ($digits[$right] ?? 0);

            return max(1, ($tens * 10) + $ones);
        }

        return $digits[$value] ?? null;
    }

    private function chineseChapterLabel(int $index): string
    {
        return match ($index) {
            1 => '第一章',
            2 => '第二章',
            3 => '第三章',
            4 => '第四章',
            5 => '第五章',
            6 => '第六章',
            7 => '第七章',
            8 => '第八章',
            9 => '第九章',
            10 => '第十章',
            default => "第{$index}章",
        };
    }
}
