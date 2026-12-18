<?php

/**
 * A small library of ideas, searches with known right answers, and pairs of texts.
 *
 *  ideas     key, title, description
 *  searches  query, relevant (keys that MUST be shown), irrelevant (keys that must NOT be shown).
 *            relevant: [] means the query is nonsense and nothing should be shown.
 *  pairs     two texts and whether they mean the same thing ("similar ideas" on the idea page)
 */
return [
    'ideas' => [
        ['key' => 'food-blog', 'title' => 'Start a food blog', 'description' => 'Share my favourite recipes and restaurant reviews.'],
        ['key' => 'food-truck', 'title' => 'Launch a street food truck', 'description' => 'Sell tacos and noodles at weekend markets.'],
        ['key' => 'marathon', 'title' => 'Train for a half marathon', 'description' => 'Run four times a week and follow a training plan.'],
        ['key' => 'yoga', 'title' => 'Morning yoga routine', 'description' => 'Stretch for twenty minutes every day to stay flexible.'],
        ['key' => 'guitar', 'title' => 'Learn to play the guitar', 'description' => 'Practise chords and songs every evening.'],
        ['key' => 'novel', 'title' => 'Write a novel', 'description' => 'Finish a 70,000 word fantasy manuscript.'],
        ['key' => 'japan', 'title' => 'Plan a trip to Japan', 'description' => 'Book flights, a rail pass and hotels in Tokyo and Kyoto.'],
        ['key' => 'budget', 'title' => 'Build a monthly budget', 'description' => 'Track spending and save for an emergency fund.'],
        ['key' => 'garden', 'title' => 'Grow vegetables on the balcony', 'description' => 'Start tomatoes and herbs in pots.'],
        ['key' => 'saas', 'title' => 'Build a side project web app', 'description' => 'Launch a small subscription software product.'],
        ['key' => 'spanish', 'title' => 'Learn Spanish', 'description' => 'Study vocabulary daily and practise speaking.'],
        ['key' => 'bookshelf', 'title' => 'Build a bookshelf', 'description' => 'Cut and assemble a wooden shelf for the living room.'],
    ],

    'searches' => [
        ['query' => 'something about cooking', 'relevant' => ['food-blog', 'food-truck'], 'irrelevant' => ['guitar', 'budget', 'saas', 'marathon']],
        ['query' => 'get fit', 'relevant' => ['marathon', 'yoga'], 'irrelevant' => ['food-blog', 'novel', 'japan']],
        ['query' => 'holiday abroad', 'relevant' => ['japan'], 'irrelevant' => ['budget', 'guitar', 'bookshelf']],
        ['query' => 'make music', 'relevant' => ['guitar'], 'irrelevant' => ['budget', 'garden', 'saas']],
        ['query' => 'save money', 'relevant' => ['budget'], 'irrelevant' => ['yoga', 'food-truck', 'japan']],
        ['query' => 'foreign languages', 'relevant' => ['spanish'], 'irrelevant' => ['garden', 'bookshelf']],
        ['query' => 'software startup', 'relevant' => ['saas'], 'irrelevant' => ['yoga', 'spanish']],
        ['query' => 'DIY furniture', 'relevant' => ['bookshelf'], 'irrelevant' => ['japan', 'guitar']],
        ['query' => 'growing plants', 'relevant' => ['garden'], 'irrelevant' => ['saas', 'budget']],
        ['query' => 'zxqv blorp wumpf', 'relevant' => [], 'irrelevant' => []],
    ],

    'pairs' => [
        ['a' => 'Start a food blog', 'b' => 'Create a cooking website for my recipes', 'similar' => true],
        ['a' => 'Learn to play the guitar', 'b' => 'Practise acoustic guitar chords every night', 'similar' => true],
        ['a' => 'Save money for a house deposit', 'b' => 'Build a savings fund to buy a home', 'similar' => true],
        ['a' => 'Train for a marathon', 'b' => 'Prepare for a long distance running race', 'similar' => true],
        ['a' => 'Start a food blog', 'b' => 'Train for a marathon', 'similar' => false],
        ['a' => 'Plan a trip to Japan', 'b' => 'Build a monthly budget', 'similar' => false],
        ['a' => 'Learn Spanish', 'b' => 'Build a bookshelf', 'similar' => false],
        ['a' => 'Write a novel', 'b' => 'Grow vegetables on the balcony', 'similar' => false],
    ],
];
