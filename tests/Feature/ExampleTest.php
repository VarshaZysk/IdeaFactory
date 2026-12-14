<?php

use Tests\TestCase;

test('the application redirects to ideas', function () {
    /** @var TestCase $this */
    $response = $this->get('/');

    $response->assertRedirect('/ideas');
});
