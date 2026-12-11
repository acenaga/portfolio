<?php

use Illuminate\Support\Facades\Route;

test('public registration is disabled', function () {
    expect(Route::has('register'))->toBeFalse();

    $this->get('/register')->assertNotFound();
});
