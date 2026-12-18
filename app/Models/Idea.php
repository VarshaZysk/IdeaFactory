<?php

namespace App\Models;

use App\IdeaStatus;
use Database\Factories\IdeaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable([
    'title',
    'description',
    'status',
    'links',
    'featured_image',
    'due_on',
])]
class Idea extends Model
{
    /** @use HasFactory<IdeaFactory> */
    use HasFactory;

    /**
     * If the due date changes, forget old reminders so the new date gets its own.
     *
     * This runs AFTER saving and clears the columns straight in the database,
     * so it works even if this model was loaded before a reminder was sent.
     */
    protected static function booted(): void
    {
        static::saved(function (self $model) {
            if ($model->wasChanged('due_on')) {
                static::whereKey($model->getKey())->update([
                    'reminded_due_soon_at' => null,
                    'reminded_overdue_at' => null,
                ]);

                // Keep the model in memory in sync with the database.
                $model->forceFill([
                    'reminded_due_soon_at' => null,
                    'reminded_overdue_at' => null,
                ]);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'links' => 'array',
            'status' => IdeaStatus::class,
            'embedding' => 'array',
            'due_on' => 'date',
            'reminded_due_soon_at' => 'datetime',
            'reminded_overdue_at' => 'datetime',
        ];
    }

    /**
     * The embedding is hundreds of numbers: keep it out of arrays and JSON.
     */
    protected $hidden = [
        'embedding',
    ];

    /**
     * The text whose meaning we turn into an embedding.
     */
    public function embeddingText(): string
    {
        return trim($this->title."\n\n".($this->description ?? ''));
    }

    /**
     * The description rendered from Markdown to HTML.
     * Usage: $idea->formatted_description
     */
    protected function formattedDescription(): Attribute
    {
        return Attribute::make(
            get: fn () => Str::markdown($this->description ?? '', [
                'html_input' => 'strip',          // remove raw HTML like <script>
                'allow_unsafe_links' => false,    // block javascript: links
            ]),
        );
    }

    public function steps(): HasMany
    {
        return $this->hasMany(Step::class)->orderBy('id');
    }

    /**
     * The first step (lowest id) that is not completed yet.
     * "Has one of many": one row picked from the steps list, in SQL.
     * Usage: $idea->nextStep   (null when there are no open steps)
     */
    public function nextStep(): HasOne
    {
        return $this->hasOne(Step::class)->ofMany(
            ['id' => 'min'],
            fn (Builder $query) => $query->where('completed', false),
        );
    }

    /**
     * Every column except the heavy embedding (hundreds of numbers per idea).
     * Use it for lists. For search, add the embedding back with ->addSelect('embedding').
     * Call it BEFORE withProgress(), which adds counts to whatever is selected.
     * Usage: $user->ideas()->withoutEmbedding()->withProgress()->get()
     */
    #[Scope]
    protected function withoutEmbedding(Builder $query): void
    {
        $query->select([
            'id',
            'user_id',
            'title',
            'description',
            'status',
            'links',
            'featured_image',
            'due_on',
            'reminded_due_soon_at',
            'reminded_overdue_at',
            'created_at',
            'updated_at',
        ]);
    }

    /**
     * Load everything the progress UI needs, without loading every step:
     * steps_count, completed_steps_count and the nextStep relation.
     * Usage: $user->ideas()->withProgress()->get()
     */
    #[Scope]
    protected function withProgress(Builder $query): void
    {
        $query
            ->withCount([
                'steps',
                'steps as completed_steps_count' => fn (Builder $query) => $query->where('completed', true),
            ])
            ->with('nextStep');
    }

    /**
     * Percentage of completed steps, 0 to 100.
     * Uses the counts from withProgress() when they were loaded,
     * otherwise falls back to two small count queries.
     * Usage: $idea->progress
     */
    protected function progress(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                $total = $this->steps_count ?? $this->steps()->count();
                $done = $this->completed_steps_count ?? $this->steps()->where('completed', true)->count();

                return $total > 0 ? (int) round($done / $total * 100) : 0;
            },
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function statusCounts(User $user): Collection
    {
        $counts = $user->ideas()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return collect(IdeaStatus::cases())
            ->mapWithKeys(fn (IdeaStatus $status) => [
                $status->value => $counts->get($status->value, 0),
            ])
            ->put('all', $user->ideas()->count());
    }

    protected $attributes = [
        'status' => 'pending',
    ];
}
