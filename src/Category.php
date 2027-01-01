<?php

namespace EloquentCategory;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Kalnoy\Nestedset\NodeTrait;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $cluster
 */
class Category extends Model
{
    use NodeTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = ['name'];

    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    public static function booted()
    {
        static::saving(function ($category) {
            $category->slug = Str::slug($category->name, '-');

            if (! $category->exists || $category->isDirty($category->getParentIdName())) {
                $category->cluster = $category->getParentId()
                    ? static::query()->whereKey($category->getParentId())->value('cluster')
                    : $category->name;
            }
        });

        static::updated(function ($category) {
            if ($category->wasChanged('cluster')) {
                $category->descendants()->update(['cluster' => $category->cluster]);
            }
        });
    }

    /**
     * Get the root category of current node.
     *
     * @return self
     */
    public function getRootNode()
    {
        return $this->ancestors()->whereIsRoot()->first();
    }

    /**
     * Determine the category last descendant of given node.
     *
     * @return bool
     */
    public function isLastDescendantOf(self $node)
    {
        return $node->isAncestorOf($this) && $this->isLastDescendant();
    }

    /**
     * Determine the category has no children means last descendant.
     *
     * @return bool
     */
    public function isLastDescendant()
    {
        return count($this->children) === 0;
    }
}
