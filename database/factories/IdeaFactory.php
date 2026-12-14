<?php

namespace Database\Factories;

use App\IdeaStatus;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Idea>
 */
class IdeaFactory extends Factory
{
    public function definition(): array
    {
        $ideas = [
            [
                'title' => 'Build a Personal Portfolio Website',
                'description' => 'Create a website to showcase my skills, projects and work experience.',
            ],
            [
                'title' => 'Learn Laravel Authentication',
                'description' => 'Understand user registration, login, logout and protected routes in Laravel.',
            ],
            [
                'title' => 'Create a Task Management Application',
                'description' => 'Build an application where users can create, manage and track their daily tasks.',
            ],
        ];

        $idea = fake()->randomElement($ideas);

        return [
            'title' => $idea['title'],
            'description' => $idea['description'],
            'links' => [],
            'status' => IdeaStatus::Pending,
            'featured_image' => null,
            'user_id' => User::factory(),
        ];
    }
}
