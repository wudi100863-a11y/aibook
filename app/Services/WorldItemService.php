<?php

namespace App\Services;

use App\Models\NovelProject;
use App\Models\WorldItem;

class WorldItemService
{
    public function upsert(NovelProject $project, array $data): array
    {
        $type = (string) $data['type'];
        $name = mb_substr(trim((string) $data['name']), 0, 120);
        $summary = trim((string) ($data['summary'] ?? ''));

        if ($this->isUselessName($name) || $this->looksLikeDraftBody($name, $summary)) {
            return [
                'item' => null,
                'created' => false,
                'ignored' => true,
                'merged' => false,
            ];
        }

        if ($type === 'character' && $this->hasConflictingLockedMainCharacter($project, $name, $summary)) {
            return [
                'item' => null,
                'created' => false,
                'ignored' => true,
                'merged' => false,
            ];
        }

        $item = $project->worldItems()
            ->where('type', $type)
            ->where('name', $name)
            ->first();

        if (! $item) {
            $item = $this->findSimilarItem($project, $type, $name, $summary);
        }

        if (! $item) {
            return [
                'item' => $project->worldItems()->create([
                    'type' => $type,
                    'name' => $name,
                    'summary' => $summary,
                ]),
                'created' => true,
                'ignored' => false,
                'merged' => false,
            ];
        }

        $item->update([
            'summary' => $this->mergeSummary($item->summary, $summary),
        ]);

        return [
            'item' => $item->fresh(),
            'created' => false,
            'ignored' => false,
            'merged' => true,
        ];
    }

    private function mergeSummary(?string $current, string $incoming): string
    {
        $current = trim((string) $current);
        $incoming = trim($incoming);

        if ($incoming === '' || $incoming === $current) {
            return $current;
        }

        if ($current === '') {
            return $incoming;
        }

        if (str_contains($current, $incoming)) {
            return $current;
        }

        return $current."\n".$incoming;
    }

    private function findSimilarItem(NovelProject $project, string $type, string $name, string $summary = ''): ?WorldItem
    {
        $normalized = $this->normalizeName($name);
        if ($normalized === '') {
            return null;
        }

        $items = $project->worldItems()
            ->where('type', $type)
            ->get();

        $sameName = $items->first(function (WorldItem $item) use ($normalized): bool {
            $candidate = $this->normalizeName($item->name);

            return $candidate !== ''
                && ($candidate === $normalized
                    || str_contains($candidate, $normalized)
                    || str_contains($normalized, $candidate));
        });

        if ($sameName) {
            return $sameName;
        }

        return null;
    }

    private function hasConflictingLockedMainCharacter(NovelProject $project, string $name, string $summary): bool
    {
        if (! $this->looksLikeMainCharacter($summary.' '.$name)) {
            return false;
        }

        $incomingName = $this->normalizeName($name);
        if ($incomingName === '') {
            return false;
        }

        return $project->worldItems()
            ->where('type', 'character')
            ->get()
            ->contains(function (WorldItem $item) use ($incomingName): bool {
                if (! $this->looksLikeMainCharacter($item->name.' '.$item->summary)) {
                    return false;
                }

                $existingName = $this->normalizeName($item->name);

                return $existingName !== ''
                    && $existingName !== $incomingName
                    && ! str_contains($existingName, $incomingName)
                    && ! str_contains($incomingName, $existingName);
            });
    }

    private function looksLikeMainCharacter(string $text): bool
    {
        $normalized = mb_strtolower($text);

        $mainSignals = ['主角', '男主', '女主', '书胆', '主人公'];
        $identitySignals = ['穿越者', '魂穿', '穿越前', '现代人', '历史爱好者', '历史系', '开局'];

        $hasMainSignal = collect($mainSignals)->contains(fn (string $signal): bool => str_contains($normalized, $signal));
        $hasIdentitySignal = collect($identitySignals)->contains(fn (string $signal): bool => str_contains($normalized, $signal));

        return $hasMainSignal && $hasIdentitySignal;
    }

    private function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name));
        $name = preg_replace('/（.*?）|\(.*?\)|《.*?》|「.*?」|【.*?】/u', '', $name) ?? $name;
        $name = preg_replace('/\s+/u', '', $name) ?? $name;

        return trim($name);
    }

    private function isUselessName(string $name): bool
    {
        $normalized = $this->normalizeName($name);
        $blocked = [
            '本次更新',
            '大纲本次更新',
            '本章补充',
            '总结',
            '章节总结',
            '本次总结',
        ];

        return in_array($normalized, $blocked, true);
    }

    private function looksLikeDraftBody(string $name, string $summary): bool
    {
        $normalizedName = $this->normalizeName($name);
        $bodySignals = ['正文', '草稿', '候选稿', 'draftbody', 'chapterdraftbody', '正文内容'];
        if (collect($bodySignals)->contains(fn (string $signal): bool => str_contains($normalizedName, $signal))) {
            return true;
        }

        $summary = trim($summary);
        if (mb_strlen($summary) < 500) {
            return false;
        }

        $paragraphs = preg_split('/\R{1,}/u', $summary) ?: [];

        return count(array_filter($paragraphs, fn (string $line): bool => mb_strlen(trim($line)) > 25)) >= 6;
    }
}
