<?php

use App\Models\BlogPost;
use App\Models\Product;
use App\Models\Store;
use EloquentCategory\Category;

return [
    'model' => Category::class,

    'clusters' => [
        'products' => [
            'model' => Product::class,
            'source_path' => __DIR__.'/../resources/products.json',
        ],

        'stores' => [
            'model' => Store::class,
        ],

        'blog_posts' => [
            'model' => BlogPost::class,
        ],
    ],
];
