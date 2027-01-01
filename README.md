# Laravel Eloquent Category

[![CI](https://github.com/freepeace13/laravel-eloquent-category/actions/workflows/ci.yml/badge.svg)](https://github.com/freepeace13/laravel-eloquent-category/actions/workflows/ci.yml)
[![Latest Version on Packagist](https://img.shields.io/packagist/v/freepeace13/laravel-eloquent-category.svg)](https://packagist.org/packages/freepeace13/laravel-eloquent-category)
[![Total Downloads](https://img.shields.io/packagist/dt/freepeace13/laravel-eloquent-category.svg)](https://packagist.org/packages/freepeace13/laravel-eloquent-category)
[![License](https://img.shields.io/github/license/freepeace13/laravel-eloquent-category)](LICENSE)

Nested categories for Laravel Eloquent models. Each model gets its own category tree (a *cluster*), and each record is assigned to one category in that tree.

```php
$post->setCategory('laravel');

Post::whereCategory('laravel')->get();

Post::categories()->getTree();
```

- All trees share one `categories` table, stored as [nested sets](https://github.com/lazychaser/laravel-nestedset).
- Records can only be assigned to leaf categories of their own model's tree.
- Trees can be seeded from JSON files with an Artisan command.
- Validation rules are included for category input.

## Requirements

- PHP 8.3, 8.4 or 8.5
- Laravel 12 or 13

## Installation

```bash
composer require freepeace13/laravel-eloquent-category
```

Publish the config and migrations, then migrate:

```bash
php artisan vendor:publish --provider="EloquentCategory\EloquentCategoryServiceProvider"
php artisan migrate
```

The migrations create the `categories` and `categorizations` tables. If your app already has a `categories` table, they fail rather than replace it.

Upgrading from 0.1.0? See the [changelog](CHANGELOG.md#020---2027-01-01).

## Setup

### 1. Add the trait to your model

```php
use EloquentCategory\CategorizableTrait;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use CategorizableTrait;
}
```

### 2. Register a cluster

Replace the example clusters in `config/category.php` with your own:

```php
'clusters' => [
    'posts' => [
        'model' => App\Models\Post::class,
        'source_path' => resource_path('categories/posts.json'), // optional
    ],
],
```

| Key | Description |
| --- | --- |
| `model` (top level) | The category model. Extend `EloquentCategory\Category` to customize it. |
| `clusters.*.model` | The model whose records are categorized. |
| `clusters.*.source_path` | Optional JSON file used to seed the tree. |

A source file is a list of names with optional `children`:

```json
[
    {
        "name": "Programming",
        "children": [
            { "name": "PHP", "children": [{ "name": "Laravel" }] },
            { "name": "JavaScript" }
        ]
    },
    { "name": "Travel" }
]
```

### 3. Create the trees

```bash
php artisan categories:sync
```

This creates a root category for each cluster and adds the categories from its source file. It is required before using a cluster, even without a source file. Running it again adds new categories; it never renames, moves or deletes existing ones.

## Usage

### Categorize records

```php
$post->setCategory('laravel');   // slug
$post->setCategory(5);           // ID
$post->setCategory($category);   // Category instance

$post->category;                 // ?EloquentCategory\Category
$post->unsetCategory();
```

`setCategory()` replaces the current category. It throws `EloquentCategory\Exceptions\CategorizableException` if the category is unknown, belongs to another cluster, or has children.

### Query records

```php
Post::whereCategory('laravel')->get();   // slug, ID or Category instance
```

This matches records assigned to that exact category, not to its descendants. An unknown category matches nothing.

You can also go from a category to its records through a relation named after the cluster in camel case, so `blog_posts` becomes `blogPosts`:

```php
$category->posts;
```

### Work with a category tree

```php
use EloquentCategory\CategoryRepository;

$categories = Post::categories();
$categories = new CategoryRepository('posts');       // by cluster name
$categories = new CategoryRepository(Post::class);   // by model class
```

| Method | Returns |
| --- | --- |
| `getTree()` | The whole cluster as a nested tree, with `children` loaded |
| `getCollection()` | The top-level categories |
| `allInDepth(int $depth = 1)` | All categories at a level, where 1 is the top level |
| `findById(int $id)` | The category in this cluster, or `null` |
| `findByName(string $name)` | The category in this cluster, or `null` |
| `findBySlug(string $slug)` | The category in this cluster, or `null` |
| `create(array $attributes, $parent = null)` | The new category, under a parent (ID or instance) or at the top level |
| `getRoot()` | The cluster's root category, or `null` before `categories:sync` |

```php
$php = Post::categories()->create(['name' => 'PHP']);

Post::categories()->create(['name' => 'Laravel'], $php);
```

### Category model

Slugs are generated from the name on every save. `Category` uses the nested set `NodeTrait`, so its [relations and queries](https://github.com/lazychaser/laravel-nestedset#usage) (`ancestors`, `descendants`, `children`, `parent`) are available, plus:

| Method | Returns |
| --- | --- |
| `getRootNode()` | The root category of its cluster |
| `isLastDescendant()` | Whether it has no children |
| `isLastDescendantOf(Category $node)` | Whether it is a leaf below the given category |

### Validation

```php
use EloquentCategory\Validation\CategoryAssignable;
use EloquentCategory\Validation\CategoryExists;

$request->validate([
    'category' => ['required', new CategoryAssignable('posts')],      // exists and is a leaf
    'parent_id' => ['nullable', new CategoryExists('posts', 'id')],   // exists
]);
```

The first argument is the cluster name or model class. The second is the column to match: `slug` (default), `id` or `name`.

## Limitations

Category names must be unique within a cluster, even under different parents. Different clusters can use the same names.

- Creating a category whose slug already exists in its cluster, including the root's (the cluster name), fails with a unique constraint error.
- When a name repeats within one source file, `categories:sync` keeps the first one and adds any children of the repeats to it. This affects the bundled `products.json` sample, which has repeated names.

## Development

```bash
composer install
composer test      # Pest and Orchestra Testbench
composer lint      # Pint (composer format to fix)
composer analyse   # Larastan
```

See the [changelog](CHANGELOG.md) for release notes.

## License

[MIT](LICENSE)
