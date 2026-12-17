<?php

use App\Models\Idea;
use App\Services\IdeaSimilarity;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Give every idea an embedding (for ideas created before this feature,
| or after the AI was unavailable).
| Usage: php artisan ideas:embed        (only ideas without one)
|        php artisan ideas:embed --all  (redo every idea)
*/
Artisan::command('ideas:embed {--all : Re-create embeddings for every idea}', function (IdeaSimilarity $similarity) {
    $ideas = Idea::query()
        ->when(! $this->option('all'), fn ($query) => $query->whereNull('embedding'))
        ->get();

    if ($ideas->isEmpty()) {
        $this->info('Every idea already has an embedding.');

        return;
    }

    $this->withProgressBar($ideas, function (Idea $idea) use ($similarity) {
        try {
            $similarity->refresh($idea);
        } catch (Throwable $e) {
            $this->newLine();
            $this->error("Idea #{$idea->id}: {$e->getMessage()}");
        }
    });

    $this->newLine(2);
    $this->info("Done: {$ideas->count()} idea(s) processed.");
})->purpose('Create embeddings for ideas so they work with meaning search');



/*
| Every morning at 9:00 (India time), remind users about ideas that are
| due today/tomorrow or overdue. The command lives in
| app/Console/Commands/SendDueDateReminders.php.
| Run it by hand any time: php artisan ideas:due-reminders
*/
Schedule::command('ideas:due-reminders')
    ->dailyAt('09:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();