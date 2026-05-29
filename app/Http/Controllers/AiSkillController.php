<?php

namespace App\Http\Controllers;

use App\Models\AiSkill;
use App\Services\AiSkillDocumentRenderer;
use App\Services\AiSkillService;
use Illuminate\Http\Request;

class AiSkillController extends Controller
{
    public function __construct(
        private readonly AiSkillService $skills,
        private readonly AiSkillDocumentRenderer $skillDocuments,
    ) {
    }

    public function index(Request $request): array
    {
        $items = $this->skills->availableSkills($request->user());
        $ownedIds = $request->user()->skillPurchases()->pluck('ai_skill_id')->all();
        $favoriteIds = $request->user()->skillFavorites()->pluck('ai_skill_id')->all();
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', ''));

        if ($search !== '') {
            $items = $items->filter(fn (AiSkill $skill) => str_contains($skill->name.$skill->summary.$skill->description, $search));
        }

        if ($category !== '') {
            $items = $items->where('category', $category);
        }

        return [
            'skills' => $items->map(fn (AiSkill $skill) => $this->payload($request, $skill, $ownedIds, $favoriteIds))->values(),
            'owned_skill_ids' => $ownedIds,
            'favorite_skill_ids' => $favoriteIds,
        ];
    }

    public function store(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', 'in:writing,world,polish,check,summary,other'],
            'summary' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'prompt' => ['required', 'string', 'max:6000'],
            'example' => ['nullable', 'string', 'max:2000'],
            'price_cents' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ]);

        return ['skill' => $this->skills->submit($request->user(), $validated)];
    }

    public function show(Request $request, AiSkill $skill): array
    {
        abort_unless($skill->isPublished() || $skill->creator_user_id === $request->user()->id || $request->user()->isAdmin(), 404);

        return [
            'skill' => $this->payload(
                $request,
                $skill,
                $request->user()->skillPurchases()->pluck('ai_skill_id')->all(),
                $request->user()->skillFavorites()->pluck('ai_skill_id')->all()
            ),
        ];
    }

    public function favorite(Request $request, AiSkill $skill): array
    {
        return ['favorited' => $this->skills->toggleFavorite($request->user(), $skill)];
    }

    private function payload(Request $request, AiSkill $skill, array $ownedIds, array $favoriteIds): array
    {
        return [
            ...$skill->toArray(),
            'prompt_document' => $this->skillDocuments->render($skill),
            'owned' => in_array($skill->id, $ownedIds, true) || $skill->isFree() || $skill->is_official || $skill->creator_user_id === $request->user()->id,
            'favorited' => in_array($skill->id, $favoriteIds, true),
            'creator' => $skill->creator?->only(['id', 'name']),
        ];
    }
}
