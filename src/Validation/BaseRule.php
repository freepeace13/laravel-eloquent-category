<?php

namespace EloquentCategory\Validation;

use EloquentCategory\Category;
use EloquentCategory\CategoryRepository;
use Illuminate\Contracts\Validation\Rule;
use InvalidArgumentException;

abstract class BaseRule implements Rule
{
    /**
     * @var string
     */
    protected $cluster;

    /**
     * @var string
     */
    protected $column;

    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct(string $cluster, string $column = 'slug')
    {
        $this->cluster = $cluster;
        $this->column = $column;
    }

    /**
     * Get repository instance.
     *
     * @return CategoryRepository
     */
    protected function repository()
    {
        return new CategoryRepository($this->cluster);
    }

    /**
     * Find category according by given key.
     *
     * @param  mixed  $value
     * @return Category|null
     */
    protected function findCategory($value)
    {
        if (! is_scalar($value) || ($this->column === 'id' && ! is_numeric($value))) {
            return null;
        }

        switch ($this->column) {
            case 'id':
                return $this->repository()->findById($value);
            case 'slug':
                return $this->repository()->findBySlug($value);
            case 'name':
                return $this->repository()->findByName($value);
            default:
                throw new InvalidArgumentException("Unsupported category column [{$this->column}].");
        }
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    abstract public function passes($attribute, $value);

    /**
     * Get the validation error message.
     *
     * @return string|array
     */
    abstract public function message();
}
