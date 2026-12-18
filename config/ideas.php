<?php

/*
| Settings for searching ideas by meaning (App\Services\IdeaSimilarity).
| Tune them in .env without touching code, then run: php artisan config:clear
*/

return [

    'search' => [

        // An idea must be at least this close in meaning (0 to 1) to show up.
        'min_score' => (float) env('SEARCH_MIN_SCORE', 0.62),

        // ...AND within this distance of the BEST result. Keeps only the ideas that
        // are about as relevant as the top one. Smaller = stricter.
        'max_gap' => (float) env('SEARCH_MAX_GAP', 0.08),

    ],

];
