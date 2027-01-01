<?php

namespace EloquentCategory;

use Ankurk91\Eloquent\HasMorphToOne;
use Ankurk91\Eloquent\Relations\MorphToOne;
use EloquentCategory\Exceptions\CategorizableException;
use Illuminate\Database\Eloquent\Builder;

trait CategorizableTrait
{
    use HasMorphToOne;

    /**
     * @param  Category|int|string  $category
     * @return Builder
     */
    public function scopeWhereCategory(Builder $query, $category)
    {
        if (is_numeric($category)) {
            $category = static::categories()->findById($category);
        }

        if (is_string($category)) {
            $category = static::categories()->findBySlug($category);
        }

        return $query->whereHas('category', function ($query) use ($category) {
            $query->whereKey($category?->getKey());
        });
    }

    /**
     * Sets the category of model.
     *
     * @param  Category|int|string  $category
     * @return array
     *
     * @throws CategorizableException
     */
    public function setCategory($category)
    {
        if (is_numeric($category)) {
            $category = static::categories()->findById($category);
        }

        if (is_string($category)) {
            $category = static::categories()->findBySlug($category);
        }

        if (is_null($category)) {
            throw CategorizableException::unknownCategory();
        }

        if (! $category->isLastDescendantOf(static::categories()->getRoot())) {
            throw CategorizableException::unassignable($category, $this);
        }

        return $this->category()->sync($category);
    }

    /**
     * Unsets category of model.
     *
     * @return int
     */
    public function unsetCategory()
    {
        return $this->category()->detach();
    }

    /**
     * Get the category relation of model.
     *
     * @return MorphToOne
     */
    public function category()
    {
        return $this->morphToOne(config('category.model'), 'categorizable', Categorization::TABLE);
    }

    /**
     * Instantiates new category repository instance of model.
     *
     * @return CategoryRepository
     */
    public static function categories()
    {
        return new CategoryRepository(static::class);
    }
}
