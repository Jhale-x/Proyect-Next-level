<?php

use Illuminate\Support\Facades\Route;

test('public educational proposal route renders its existing view', function () {
    $this->get(route('propuesta_educativa'))
        ->assertOk()
        ->assertSee('Propuesta Educativa');
});

test('registered controller routes resolve to existing methods', function () {
    $missingTargets = collect(Route::getRoutes())
        ->map(function ($route) {
            $action = $route->getActionName();
            if (!str_contains($action, '@')) {
                return null;
            }

            [$class, $method] = explode('@', $action, 2);
            return class_exists($class) && method_exists($class, $method) ? null : $action;
        })
        ->filter()
        ->values();

    expect($missingTargets)->toBeEmpty();
});

test('registered route names are unique', function () {
    $duplicateNames = collect(Route::getRoutes())
        ->map(fn ($route) => $route->getName())
        ->filter()
        ->duplicates()
        ->values();

    expect($duplicateNames)->toBeEmpty();
});
