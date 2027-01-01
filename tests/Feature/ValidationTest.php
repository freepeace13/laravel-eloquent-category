<?php

use EloquentCategory\Tests\Fixtures\Post;
use EloquentCategory\Validation\CategoryAssignable;
use EloquentCategory\Validation\CategoryExists;
use Illuminate\Support\Facades\Validator;

beforeEach(fn () => $this->artisan('categories:sync'));

function passes(mixed $value, object $rule): bool
{
    return Validator::make(['category' => $value], ['category' => $rule])->passes();
}

it('checks that a category exists', function () {
    expect(passes('php', new CategoryExists('posts')))->toBeTrue()
        ->and(passes('missing', new CategoryExists('posts')))->toBeFalse()
        ->and(passes('php', new CategoryExists('products')))->toBeFalse()
        ->and(passes('PHP', new CategoryExists(Post::class, 'name')))->toBeTrue()
        ->and(passes(Post::categories()->findBySlug('php')->id, new CategoryExists('posts', 'id')))->toBeTrue();
});

it('checks that a category can be assigned', function () {
    expect(passes('laravel', new CategoryAssignable('posts')))->toBeTrue()
        ->and(passes('php', new CategoryAssignable('posts')))->toBeFalse()
        ->and(passes('missing', new CategoryAssignable('posts')))->toBeFalse();
});

it('fails instead of erroring on malformed input', function () {
    expect(passes(['php'], new CategoryExists('posts')))->toBeFalse()
        ->and(passes('abc', new CategoryExists('posts', 'id')))->toBeFalse();
});
