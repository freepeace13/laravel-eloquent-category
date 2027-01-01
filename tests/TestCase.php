<?php

namespace EloquentCategory\Tests;

use EloquentCategory\EloquentCategoryServiceProvider;
use EloquentCategory\Tests\Fixtures\Post;
use EloquentCategory\Tests\Fixtures\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Kalnoy\Nestedset\NestedSetServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            NestedSetServiceProvider::class,
            EloquentCategoryServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', env('TEST_DB_CONNECTION', 'testing'));
        $app['config']->set('category.clusters', [
            'posts' => [
                'model' => Post::class,
                'source_path' => __DIR__.'/Fixtures/posts.json',
            ],
            'products' => [
                'model' => Product::class,
            ],
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        foreach (['posts', 'products'] as $table) {
            Schema::dropIfExists($table);
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->string('title');
            });
        }
    }
}
