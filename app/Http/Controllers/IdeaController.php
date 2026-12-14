<?php

namespace App\Http\Controllers;

use App\Actions\CreateIdea;
use App\Actions\UpdateIdea;
use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class IdeaController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $ideas = $user
            ->ideas()
            ->when(
                in_array($request->status, array_column(IdeaStatus::cases(), 'value')),
                fn ($query) => $query->where('status', $request->status)
            )
            ->latest()
            ->get();

        $statusCounts = Idea::statusCounts($user);

        return view('ideas.index', [
            'ideas' => $ideas,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function store(
        Request $request,
        CreateIdea $createIdea,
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

        return redirect('/ideas')->with('success', 'Idea created!');
    }

    public function show(Idea $idea)
    {
        Gate::authorize('workWith', $idea);

        return view('ideas.show', [
            'idea' => $idea,
        ]);
    }

    public function update(
        Request $request,
        Idea $idea,
        UpdateIdea $updateIdea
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

        return redirect('/ideas/'.$idea->id)
            ->with('success', 'Idea updated!');
    }

    public function destroy(Idea $idea)
    {
        Gate::authorize('workWith', $idea);

        $idea->delete();

        return redirect('/ideas');
    }
}
