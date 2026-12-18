<?php

namespace App\Http\Requests;

use App\IdeaStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The rules for creating AND updating an idea, so they can never drift apart.
 */
class IdeaRequest extends FormRequest
{
    /**
     * Creating is open to any signed-in user. Updating needs the idea to be theirs.
     * This runs before validation, so someone else's idea answers 403, not "invalid input".
     */
    public function authorize(): bool
    {
        $idea = $this->route('idea');

        return $idea === null || $this->user()->can('update', $idea);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(IdeaStatus::class)],
            'links' => ['nullable', 'array'],
            'links.*' => ['url'],
            'steps' => ['nullable', 'array'],
            'steps.*.id' => ['nullable', 'integer'],
            'steps.*.description' => ['required', 'string', 'max:255'],
            'steps.*.completed' => ['required', 'boolean'],
            'due_on' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
