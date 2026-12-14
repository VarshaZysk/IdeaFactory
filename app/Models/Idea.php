<?php

namespace App\Models;

use App\IdeaStatus;
use Database\Factories\IdeaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable([
    'title',
    'description',
    'status',
    'links',
    'featured_image',
])]
class Idea extends Model
{
    /** @use HasFactory<IdeaFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'links' => 'array',
            'status' => IdeaStatus::class,
        ];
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
        return $this->hasMany(Step::class);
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
