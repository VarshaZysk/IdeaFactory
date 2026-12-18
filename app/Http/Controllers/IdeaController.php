<?php

namespace App\Http\Controllers;

use App\Actions\CreateIdea;
use App\Actions\UpdateIdea;
use App\Http\Requests\IdeaRequest;
use App\Http\Resources\IdeaResource;
use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use App\Services\IdeaSimilarity;
use App\Support\AiGuard;
use App\Support\DueReminders;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class IdeaController extends Controller
{
    /**
     * How many searches by meaning one user may make per hour (keeps us inside the free tier).
     */
    private const MAX_SEARCHES_PER_HOUR = 30;

    /**
     * How many idea cards one page of the list shows.
     */
    private const IDEAS_PER_PAGE = 12;

    public function index(Request $request, IdeaSimilarity $similarity, AiGuard $guard): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $search = trim((string) $request->query('q', ''));

        $query = $user
            ->ideas()
            ->withoutEmbedding()
            ->withProgress()
            ->when(
                in_array($request->status, array_column(IdeaStatus::cases(), 'value')),
                fn ($query) => $query->where('status', $request->status)
            )
            ->latest()
            ->latest('id');

        $scores = [];
        $searchFallback = false;
        $pagination = null;

        if ($search === '') {
            $page = $query->paginate(self::IDEAS_PER_PAGE)->withQueryString();

            $ideas = $page->getCollection();
            $pagination = [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'prev_url' => $page->previousPageUrl(),
                'next_url' => $page->nextPageUrl(),
            ];
        } else {
            // Every search by meaning is a paid embedding call, so limit it per user.
            if ($guard->attempt('idea-searches', $user->id, self::MAX_SEARCHES_PER_HOUR) !== null) {
                // Over the limit: no AI call, plain word matching only.
                $searchFallback = true;
                $ideas = $this->searchByWords($query, $search);
            } else {
                try {
                    // Search by meaning: one embedding for the search text, then rank.
                    // Ranking needs the embeddings, so add them back for this one query.
                    $matches = $similarity->search((clone $query)->addSelect('embedding')->get(), $search);

                    $ideas = $matches->pluck('idea');
                    $scores = $matches->mapWithKeys(fn (array $match) => [
                        $match['idea']->id => (int) round($match['score'] * 100),
                    ])->all();
                } catch (Throwable $e) {
                    // AI not available: fall back to plain word matching.
                    report($e);

                    $searchFallback = true;
                    $ideas = $this->searchByWords($query, $search);
                }
            }
        }

        $statusCounts = Idea::statusCounts($user);

        return Inertia::render('Ideas/Index', [
            'ideas' => IdeaResource::collection($ideas)->resolve(),
            'statusCounts' => $statusCounts,
            'status' => $request->query('status'),
            'search' => $search,
            'scores' => (object) $scores,
            'searchFallback' => $searchFallback,
            // Only the plain list is paged. A search shows its best matches on one page.
            'pagination' => $pagination,
        ]);
    }

    public function store(
        IdeaRequest $request,
        CreateIdea $createIdea,
        DueReminders $reminders,
        #[CurrentUser] User $user
    ) {
        // One idea is created at a time per user. A second request that arrives while the
        // first is still saving (a double click) is ignored, so it can't create a duplicate.
        $created = Cache::lock('create-idea:'.$user->id, 10)->get(function () use ($createIdea, $request, $user) {
            $createIdea->handle(
                $user,
                $request->safe()->except('image'),
                $request->file('image')
            );

            return true;
        });

        if (! $created) {
            return redirect()->route('idea.index')->with('success', 'Your idea is already being saved.');
        }

        // Due today/tomorrow (or already past)? Remind right away, don't wait for 9 am.
        $reminders->send($user->id);

        return redirect()->route('idea.index')->with('success', 'Idea created!');
    }

    public function show(Idea $idea, IdeaSimilarity $similarity): Response
    {
        Gate::authorize('view', $idea);

        $idea->load('steps');

        return Inertia::render('Ideas/Show', [
            'idea' => IdeaResource::make($idea)->resolve(),
            // Uses stored embeddings only: no AI call when opening a page.
            'similarIdeas' => $similarity->similarTo($idea)
                ->map(fn (array $match) => [
                    'id' => $match['idea']->id,
                    'title' => $match['idea']->title,
                    'status' => [
                        'value' => $match['idea']->status->value,
                        'label' => $match['idea']->status->label(),
                    ],
                    'score' => (int) round($match['score'] * 100),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function update(
        IdeaRequest $request,
        Idea $idea,
        UpdateIdea $updateIdea,
        DueReminders $reminders
    ) {
        // IdeaRequest already checked that this idea belongs to the user.
        $updateIdea->handle(
            $request->safe()->except('image'),
            $idea,
            $request->file('image')
        );

        // New or changed due date that is close? Remind right away, don't wait for 9 am.
        $reminders->send($idea->user_id);

        return redirect()
            ->route('idea.show', $idea)
            ->with('success', 'Idea updated!');
    }

    /**
     * "Flick the switch": mark an idea as completed.
     * Shown on the idea page when every step is done.
     */
    public function complete(Idea $idea)
    {
        Gate::authorize('update', $idea);

        $idea->update(['status' => IdeaStatus::Completed]);

        return redirect()
            ->route('idea.show', $idea)
            ->with('success', 'Idea completed. It is fully lit!');
    }

    public function destroy(Idea $idea)
    {
        Gate::authorize('delete', $idea);

        $idea->delete();

        return redirect()->route('idea.index');
    }

    /**
     * Plain word matching in the title and description. No AI call.
     *
     * @param  Builder<Idea>|HasMany<Idea, User>  $query
     * @return Collection<int, Idea>
     */
    private function searchByWords(Builder|HasMany $query, string $search): Collection
    {
        return $query
            ->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"))
            ->get();
    }
}
