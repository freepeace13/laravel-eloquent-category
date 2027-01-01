<?php

use EloquentCategory\Category;
use EloquentCategory\Tests\Fixtures\Post;
use EloquentCategory\Tests\Fixtures\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('lets two clusters use the same category name', function () {
    $this->artisan('categories:sync');
    $travel = Product::categories()->create(['name' => 'Travel']);

    $post = Post::create(['title' => 'Trip']);
    $post->setCategory('travel');
    $product = Product::create(['title' => 'Suitcase']);
    $product->setCategory('travel');

    expect(Product::categories()->findBySlug('travel')->is($travel))->toBeTrue()
        ->and(Post::categories()->findBySlug('travel')->is($travel))->toBeFalse()
        ->and($product->category->is($travel))->toBeTrue()
        ->and($post->category->is($travel))->toBeFalse()
        ->and(Post::whereCategory('travel')->pluck('title')->all())->toBe(['Trip'])
        ->and(Product::whereCategory('travel')->pluck('title')->all())->toBe(['Suitcase']);
});

it('syncs source files that share names', function () {
    config()->set('category.clusters.products.source_path', __DIR__.'/../Fixtures/posts.json');

    $this->artisan('categories:sync')->assertSuccessful();
    $this->artisan('categories:sync')->assertSuccessful();

    expect(Product::categories()->clusteredQuery()->count())->toBe(5)
        ->and(Post::categories()->clusteredQuery()->count())->toBe(5)
        ->and(Category::isBroken())->toBeFalse();
});

it('keeps names unique within a cluster', function () {
    $this->artisan('categories:sync');

    Post::categories()->create(['name' => 'Laravel']);
})->throws(UniqueConstraintViolationException::class);

it('updates the cluster of a whole branch when it moves', function () {
    $this->artisan('categories:sync');

    Post::categories()->findBySlug('programming')
        ->appendToNode(Product::categories()->getRoot())
        ->save();

    expect(Category::where('cluster', 'products')->pluck('slug')->sort()->values()->all())
        ->toBe(['javascript', 'laravel', 'php', 'products', 'programming'])
        ->and(Category::where('cluster', 'posts')->pluck('slug')->sort()->values()->all())
        ->toBe(['posts', 'travel']);
});

it('upgrades existing categories', function () {
    $migration = require __DIR__.'/../../database/migrations/2027_01_01_000000_add_cluster_to_categories_table.php';
    $this->artisan('categories:sync');
    $migration->down();
    expect(Schema::hasColumn('categories', 'cluster'))->toBeFalse();

    $migration->up();

    expect(DB::table('categories')->whereNull('cluster')->count())->toBe(0)
        ->and(DB::table('categories')->where('cluster', 'posts')->count())->toBe(6)
        ->and(DB::table('categories')->where('cluster', 'products')->count())->toBe(1);

    Product::categories()->create(['name' => 'Travel']);
});

it('can be rolled back when clusters share names', function () {
    $migration = require __DIR__.'/../../database/migrations/2027_01_01_000000_add_cluster_to_categories_table.php';
    $this->artisan('categories:sync');
    $travel = Product::categories()->create(['name' => 'Travel']);

    $migration->down();

    expect(DB::table('categories')->where('id', $travel->id)->value('slug'))->toBe('travel-'.$travel->id)
        ->and(DB::table('categories')->where('slug', 'travel')->count())->toBe(1);

    $migration->up();
});
