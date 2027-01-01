<?php

use EloquentCategory\Category;
use EloquentCategory\Exceptions\CategorizableException;
use EloquentCategory\Tests\Fixtures\Post;

beforeEach(function () {
    $this->artisan('categories:sync');
    $this->post = Post::create(['title' => 'Hello']);
});

it('assigns a category by instance, id or slug', function (mixed $value) {
    $this->post->setCategory($value);

    expect($this->post->fresh()->category->slug)->toBe('laravel');
})->with([
    'instance' => fn () => Post::categories()->findBySlug('laravel'),
    'id' => fn () => Post::categories()->findBySlug('laravel')->id,
    'slug' => fn () => 'laravel',
]);

it('replaces and removes the category', function () {
    $this->post->setCategory('laravel');
    $this->post->setCategory('travel');
    expect($this->post->fresh()->category->slug)->toBe('travel');

    $this->post->unsetCategory();
    expect($this->post->fresh()->category)->toBeNull();
});

it('rejects a category that has children', function () {
    $this->post->setCategory('programming');
})->throws(CategorizableException::class);

it('rejects an unknown category', function () {
    $this->post->setCategory('missing');
})->throws(CategorizableException::class);

it('filters models by category', function () {
    $this->post->setCategory('laravel');
    Post::create(['title' => 'Uncategorized']);

    $category = Post::categories()->findBySlug('laravel');

    expect(Post::whereCategory('laravel')->pluck('title')->all())->toBe(['Hello'])
        ->and(Post::whereCategory($category->id)->count())->toBe(1)
        ->and(Post::whereCategory($category)->count())->toBe(1)
        ->and(Post::whereCategory('travel')->count())->toBe(0)
        ->and(Post::whereCategory('missing')->count())->toBe(0);
});

it('exposes the models of a category', function () {
    $this->post->setCategory('laravel');

    expect(Category::whereSlug('laravel')->first()->posts->pluck('title')->all())->toBe(['Hello']);
});
