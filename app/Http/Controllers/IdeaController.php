<?php

namespace App\Http\Controllers;

use App\Actions\CreateIdea;
use App\Actions\UpdateIdea;
use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use App\Services\IdeaSimilarity;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Throwable;
use App\Support\DueReminders;

class IdeaController extends Controller
{
    public function index(Request $request, IdeaSimilarity $similarity)
    {
        /** @var User $user */
        $user = Auth::user();

        $search = trim((string) $request->query('q', ''));

        $query = $user
            ->ideas()
            ->withProgress()
            ->when(
                in_array($request->status, array_column(IdeaStatus::cases(), 'value')),
                fn ($query) => $query->where('status', $request->status)
            )
            ->latest();

        $scores = [];
        $searchFallback = false;

        if ($search === '') {
            $ideas = $query->get();
        } else {
            try {
                // Search by meaning: one embedding for the search text, then rank.
                $matches = $similarity->search($query->get(), $search);

                $ideas = $matches->pluck('idea');
                $scores = $matches->mapWithKeys(fn (array $match) => [
                    $match['idea']->id => (int) round($match['score'] * 100),
                ])->all();
            } catch (Throwable $e) {
                // AI not available: fall back to plain word matching.
                report($e);

                $searchFallback = true;
                $ideas = $query
                    ->where(fn ($q) => $q
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%"))
                    ->get();
            }
        }

        $statusCounts = Idea::statusCounts($user);

        return view('ideas.index', [
            'ideas' => $ideas,
            'statusCounts' => $statusCounts,
            'search' => $search,
            'scores' => $scores,
            'searchFallback' => $searchFallback,
        ]);
    }

    public function store(
        Request $request,
        CreateIdea $createIdea,
        DueReminders $reminders,
        #[CurrentUser] User $user
    ) {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'links' => ['nullable', 'array'],
            'links.*' => ['url'],
            'steps' => ['nullable', 'array'],
            'steps.*.description' => ['required', 'string', 'max:255'],
            'steps.*.completed' => ['required', 'boolean'],
            'due_on' => ['nullable', 'date'],
            'image' => Rule::excludeIf(
                ! $request->hasFile('image')
            ),
        ]);

        $image = $request->file('image');

        unset($validated['image']);

        $createIdea->handle(
            $user,
            $validated,
            $image
        );

        
        // Due today/tomorrow (or already past)? Remind right away, don't wait for 9 am.
        $reminders->send($user->id);

        return redirect('/ideas')->with('success', 'Idea created!');
    }

    public function show(Idea $idea, IdeaSimilarity $similarity)
    {
        Gate::authorize('workWith', $idea);

        return view('ideas.show', [
            'idea' => $idea,
            // Uses stored embeddings only: no AI call when opening a page.
            'similarIdeas' => $similarity->similarTo($idea),
        ]);
    }

    public function update(
        Request $request,
        Idea $idea,
        UpdateIdea $updateIdea,
        DueReminders $reminders
    ) {
        Gate::authorize('workWith', $idea);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'links' => ['nullable', 'array'],
            'links.*' => ['url'],
            'steps' => ['nullable', 'array'],
            'steps.*.description' => ['required', 'string', 'max:255'],
            'steps.*.completed' => ['required', 'boolean'],
            'due_on' => ['nullable', 'date'],
            'image' => Rule::excludeIf(
                ! $request->hasFile('image')
            ),
        ]);

        $image = $request->file('image');

        unset($validated['image']);

        $updateIdea->handle(
            $validated,
            $idea,
            $image
        );

        
        // New or changed due date that is close? Remind right away, don't wait for 9 am.
        $reminders->send($idea->user_id);

        return redirect('/ideas/'.$idea->id)
            ->with('success', 'Idea updated!');
    }

    /**
     * "Flick the switch": mark an idea as completed.
     * Shown on the idea page when every step is done.
     */
    public function complete(Idea $idea)
    {
        Gate::authorize('workWith', $idea);

        $idea->update(['status' => IdeaStatus::Completed]);

        return redirect()
            ->route('idea.show', $idea)
            ->with('success', 'Idea completed. It is fully lit!');
    }

    public function destroy(Idea $idea)
    {
        Gate::authorize('workWith', $idea);

        $idea->delete();

        return redirect('/ideas');
    }
}