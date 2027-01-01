<?php

use EloquentCategory\CategoryRepository;
use EloquentCategory\Exceptions\CategorizableException;
use EloquentCategory\Tests\Fixtures\Post;
use EloquentCategory\Tests\Fixtures\Product;

beforeEach(fn () => $this->artisan('categories:sync'));

it('can be built from a cluster name or a model class', function () {
    expect((new CategoryRepository('posts'))->getRoot()->is(Post::categories()->getRoot()))->toBeTrue();
});

it('rejects unknown clusters', function () {
    new CategoryRepository('unknown');
})->throws(CategorizableException::class);

it('returns the whole cluster as a tree', function () {
    $tree = Post::categories()->getTree();

    expect($tree->pluck('name')->all())->toBe(['Programming', 'Travel'])
        ->and($tree[0]->children->pluck('name')->all())->toBe(['PHP', 'JavaScript'])
        ->and($tree[0]->children[0]->children->pluck('name')->all())->toBe(['Laravel']);
});

it('returns the top level categories', function () {
    expect(Post::categories()->getCollection()->pluck('name')->all())->toBe(['Programming', 'Travel']);
});

it('lists categories at a depth', function () {
    expect(Post::categories()->allInDepth(1)->pluck('name')->all())->toBe(['Programming', 'Travel'])
        ->and(Post::categories()->allInDepth(2)->pluck('name')->all())->toBe(['PHP', 'JavaScript']);
});

it('finds categories only within the cluster', function () {
    $php = Post::categories()->findBySlug('php');

    expect($php->name)->toBe('PHP')
        ->and(Post::categories()->findById($php->id)->is($php))->toBeTrue()
        ->and(Post::categories()->findByName('PHP')->is($php))->toBeTrue()
        ->and(Product::categories()->findBySlug('php'))->toBeNull();
});

it('creates categories under the root or a parent', function () {
    $books = Product::categories()->create(['name' => 'Books']);
    $novels = Product::categories()->create(['name' => 'Novels'], $books->id);

    expect($novels->fresh()->parent->is($books))->toBeTrue()
        ->and($novels->fresh()->getRootNode()->is(Product::categories()->getRoot()))->toBeTrue();
});

it('rejects a parent from another cluster', function () {
    Product::categories()->create(['name' => 'Books'], Post::categories()->findBySlug('php'));
})->throws(CategorizableException::class);

it('rejects the root of another cluster as parent', function () {
    Product::categories()->create(['name' => 'Books'], Post::categories()->getRoot());
})->throws(CategorizableException::class);

it('rejects an unknown parent id', function () {
    Product::categories()->create(['name' => 'Books'], 999);
})->throws(CategorizableException::class);
