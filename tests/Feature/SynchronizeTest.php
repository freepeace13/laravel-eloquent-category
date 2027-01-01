<?php

use EloquentCategory\Category;
use EloquentCategory\Tests\Fixtures\Post;
use EloquentCategory\Tests\Fixtures\Product;

it('creates a root per cluster and seeds the source file', function () {
    $this->artisan('categories:sync')->assertSuccessful();

    expect(Post::categories()->hasRoot())->toBeTrue()
        ->and(Product::categories()->hasRoot())->toBeTrue()
        ->and(Post::categories()->clusteredQuery()->pluck('slug')->sort()->values()->all())
        ->toBe(['javascript', 'laravel', 'php', 'programming', 'travel'])
        ->and(Product::categories()->clusteredQuery()->count())->toBe(0);
});

it('is safe to run more than once', function () {
    $this->artisan('categories:sync')->assertSuccessful();
    $count = Category::count();
    $this->artisan('categories:sync')->assertSuccessful();

    expect(Category::count())->toBe($count)
        ->and(Category::isBroken())->toBeFalse();
});

it('resolves the bundled source file in the default config', function () {
    $config = require __DIR__.'/../../config/category.php';

    expect($config['clusters']['products']['source_path'])->toBeReadableFile();
});

it('seeds the bundled product categories', function () {
    $config = require __DIR__.'/../../config/category.php';
    config()->set('category.clusters', [
        'products' => [
            'model' => Product::class,
            'source_path' => $config['clusters']['products']['source_path'],
        ],
    ]);

    $this->artisan('categories:sync')->assertSuccessful();

    expect(Product::categories()->findBySlug('electronic-devices'))->not->toBeNull()
        ->and(Category::isBroken())->toBeFalse();
});
