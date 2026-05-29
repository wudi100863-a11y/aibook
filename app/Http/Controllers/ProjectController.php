<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\AiGenerationJob;
use App\Models\NovelProject;
use App\Models\StoryNode;
use App\Models\WorldItem;
use App\Services\BillingService;
use App\Services\ChapterService;
use App\Services\ProjectWorkspaceService;
use App\Services\WorldItemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectWorkspaceService $workspace,
        private readonly ChapterService $chapters,
        private readonly WorldItemService $worldItems,
        private readonly BillingService $billing,
    ) {
    }

    public function index(Request $request): array
    {
        return [
            'projects' => NovelProject::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->get(),
        ];
    }

    public function store(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'genre' => ['nullable', 'string', 'max:60'],
            'premise' => ['nullable', 'string'],
            'style_guide' => ['nullable', 'string'],
            'target_words' => ['nullable', 'integer', 'min:1000', 'max:10000000'],
        ]);

        $project = NovelProject::create($validated + ['user_id' => $request->user()->id]);

        return ['project' => $project];
    }

    public function show(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        return $this->workspace->load($project, $request->user());
    }

    public function update(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:120'],
            'genre' => ['nullable', 'string', 'max:60'],
            'premise' => ['nullable', 'string'],
            'style_guide' => ['nullable', 'string'],
            'target_words' => ['nullable', 'integer', 'min:1000', 'max:10000000'],
        ]);

        $project->update($validated);

        return ['project' => $project->fresh()];
    }

    public function destroy(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        DB::transaction(function () use ($project): void {
            AiGenerationJob::query()
                ->where('novel_project_id', $project->id)
                ->whereIn('status', ['queued', 'running'])
                ->get()
                ->each(fn ($job) => $this->billing->releaseReservation($job));

            $project->delete();
        });

        return ['ok' => true];
    }

    public function storeWorldItem(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        $validated = $request->validate([
            'type' => ['required', 'in:setting,character,world,foreshadow,timeline,note'],
            'name' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string'],
        ]);

        $result = $this->worldItems->upsert($project, $validated);

        return [
            'item' => $result['item'],
            'created' => $result['created'],
            'ignored' => $result['ignored'] ?? false,
            'meta' => [
                'merged' => $result['merged'] ?? false,
            ],
        ];
    }

    public function updateWorldItem(Request $request, NovelProject $project, WorldItem $worldItem): array
    {
        $this->authorizeProject($request, $project);
        abort_unless($worldItem->novel_project_id === $project->id, 404);

        $validated = $request->validate([
            'type' => ['required', 'in:setting,character,world,foreshadow,timeline,note'],
            'name' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string'],
        ]);

        $worldItem->update($validated);

        return ['item' => $worldItem->fresh()];
    }

    public function destroyWorldItem(Request $request, NovelProject $project, WorldItem $worldItem): array
    {
        $this->authorizeProject($request, $project);
        abort_unless($worldItem->novel_project_id === $project->id, 404);

        $worldItem->delete();

        return ['ok' => true];
    }

    public function storeStoryNode(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'exists:story_nodes,id'],
            'type' => ['required', 'in:volume,part,chapter,beat'],
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['nullable', 'string'],
            'goal' => ['nullable', 'string'],
        ]);

        if (! empty($validated['parent_id'])) {
            abort_unless(StoryNode::whereKey($validated['parent_id'])->where('novel_project_id', $project->id)->exists(), 404);
        }

        $position = (int) $project->storyNodes()->max('position') + 1;

        return ['node' => $project->storyNodes()->create($validated + ['position' => $position])];
    }

    public function storeChapter(Request $request, NovelProject $project): array
    {
        $this->authorizeProject($request, $project);

        $validated = $request->validate([
            'story_node_id' => ['nullable', 'exists:story_nodes,id'],
            'title' => ['required', 'string', 'max:160'],
            'content' => ['nullable', 'string'],
            'summary' => ['nullable', 'string'],
        ]);

        return ['chapter' => $this->chapters->create($project, $validated)];
    }

    public function updateChapter(Request $request, NovelProject $project, Chapter $chapter): array
    {
        $this->authorizeProject($request, $project);
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'content' => ['nullable', 'string'],
            'summary' => ['nullable', 'string'],
        ]);

        return ['chapter' => $this->chapters->update($project, $chapter, $validated)];
    }

    public function export(Request $request, NovelProject $project, string $format)
    {
        $this->authorizeProject($request, $project);
        abort_unless(in_array($format, ['txt', 'md'], true), 404);

        $chapters = $project->chapters()->get();
        $content = $format === 'md'
            ? "# {$project->title}\n\n".$chapters->map(fn ($chapter) => "## {$chapter->title}\n\n{$chapter->content}")->implode("\n\n")
            : $project->title."\n\n".$chapters->map(fn ($chapter) => "{$chapter->title}\n\n{$chapter->content}")->implode("\n\n");

        return response($content, 200, [
            'Content-Type' => $format === 'md' ? 'text/markdown; charset=UTF-8' : 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.rawurlencode($project->title).'.'.$format.'"',
        ]);
    }

    private function authorizeProject(Request $request, NovelProject $project): void
    {
        abort_unless($project->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
    }

}
