<?php

use Inertia\Testing\AssertableInertia as Assert;

it('renders the marketing pages as inertia pages', function (string $path, string $component): void {
    $this->get($path)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/', 'welcome/Index'],
    ['/pricing', 'site/Pricing'],
    ['/features', 'site/Features'],
    ['/faq', 'site/Faq'],
    ['/contact', 'site/Contact'],
    ['/terms', 'site/Terms'],
    ['/privacy', 'site/Privacy'],
]);
