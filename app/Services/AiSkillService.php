<?php

namespace App\Services;

use App\Models\AiSkill;
use App\Models\AiSkillFavorite;
use App\Models\AiSkillPurchase;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AiSkillService
{
    public function __construct(private readonly AiSkillDocumentRenderer $skillDocuments)
    {
    }

    /**
     * @return Collection<int, AiSkill>
     */
    public function availableSkills(User $user): Collection
    {
        return AiSkill::query()
            ->with('creator:id,name,email')
            ->where(function ($query) use ($user): void {
                $query->where(function ($published): void {
                    $published->where('review_status', 'approved')
                        ->where('publish_status', 'published');
                })->orWhere('creator_user_id', $user->id);
            })
            ->orderByDesc('is_core')
            ->orderByDesc('is_official')
            ->orderByDesc('is_recommended')
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<int>  $skillIds
     * @return array<int, AiSkill>
     */
    public function resolveUsableSkills(User $user, array $skillIds): array
    {
        $skillIds = collect($skillIds)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();

        if ($skillIds === []) {
            return [];
        }

        $skills = AiSkill::query()->whereIn('id', $skillIds)->get()->keyBy('id');

        foreach ($skillIds as $skillId) {
            $skill = $skills->get($skillId);

            if (! $skill || ! $this->canUse($user, $skill)) {
                throw ValidationException::withMessages([
                    'skill_ids' => 'Skill 未发布、未购买或没有使用权限。',
                ]);
            }
        }

        return $skills->values()->all();
    }

    /**
     * @return array<int, AiSkill>
     */
    public function resolveMentionedSkills(User $user, string $instruction, array $skillIds): array
    {
        $mentionedIds = $this->mentionedSkillIds($user, $instruction);
        $skillIds = collect($skillIds)
            ->merge($mentionedIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $this->resolveUsableSkills($user, $skillIds);
    }

    /**
     * @return array<int>
     */
    private function mentionedSkillIds(User $user, string $instruction): array
    {
        if (! str_contains($instruction, '@')) {
            return [];
        }

        return $this->availableSkills($user)
            ->filter(fn (AiSkill $skill) => str_contains($instruction, '@'.$skill->name))
            ->pluck('id')
            ->values()
            ->all();
    }

    public function canUse(User $user, AiSkill $skill): bool
    {
        if ($skill->creator_user_id === $user->id) {
            return true;
        }

        if (! $skill->isPublished()) {
            return false;
        }

        if ($skill->is_official || $skill->is_core || $skill->isFree()) {
            return true;
        }

        return AiSkillPurchase::query()
            ->where('user_id', $user->id)
            ->where('ai_skill_id', $skill->id)
            ->exists();
    }

    public function submit(User $user, array $data): AiSkill
    {
        return AiSkill::create([
            'creator_user_id' => $user->id,
            'name' => trim((string) $data['name']),
            'slug' => $this->uniqueSlug((string) $data['name']),
            'category' => $data['category'],
            'summary' => trim((string) $data['summary']),
            'description' => trim((string) ($data['description'] ?? '')),
            'prompt' => $this->normalizedPrompt($data),
            'example' => trim((string) ($data['example'] ?? '')),
            'price_cents' => (int) ($data['price_cents'] ?? 0),
            'commission_rate' => 70,
            'is_official' => false,
            'is_core' => false,
            'is_recommended' => false,
            'review_status' => 'pending_review',
            'publish_status' => 'draft',
        ]);
    }

    public function toggleFavorite(User $user, AiSkill $skill): bool
    {
        abort_unless($this->canUse($user, $skill) || $skill->isPublished(), 403);

        $favorite = AiSkillFavorite::query()
            ->where('user_id', $user->id)
            ->where('ai_skill_id', $skill->id)
            ->first();

        if ($favorite) {
            $favorite->delete();

            return false;
        }

        AiSkillFavorite::create([
            'user_id' => $user->id,
            'ai_skill_id' => $skill->id,
        ]);

        return true;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = 'skill';
        }

        $slug = $base;
        $index = 2;

        while (AiSkill::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$index;
            $index++;
        }

        return $slug;
    }

    private function normalizedPrompt(array $data): string
    {
        $skill = (object) [
            'name' => trim((string) $data['name']),
            'category' => $data['category'],
            'summary' => trim((string) $data['summary']),
            'description' => trim((string) ($data['description'] ?? '')),
            'prompt' => trim((string) $data['prompt']),
            'example' => trim((string) ($data['example'] ?? '')),
        ];

        return $this->skillDocuments->render($skill);
    }
}
