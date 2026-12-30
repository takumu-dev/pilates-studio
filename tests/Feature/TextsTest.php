<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Page;

test('the pages have the texts of the language', function (string $locale, string $title, string $pageLocale) {
    app()->setLocale($locale);

    $this->get(route('login'))->assertInertia(fn (Page $page) => $page
        ->where('locale', $pageLocale)
        ->where('texts', fn ($texts): bool => $texts['schedule.title'] === $title));
})->with([
    'Indonesian' => ['id', 'Jadwal', 'id'],
    'English' => ['en', 'Schedule', 'en'],
    'a language without texts' => ['fr_FR', 'Schedule', 'fr-FR'],
]);
