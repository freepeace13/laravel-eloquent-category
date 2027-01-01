<?php

namespace EloquentCategory;

use EloquentCategory\Exceptions\CategorizableException;
use Kalnoy\Nestedset\Collection;
use Kalnoy\Nestedset\QueryBuilder;

class CategoryRepository
{
    /**
     * @var string
     */
    protected $cluster;

    /**
     * Create a new repository instance.
     *
     * @return void
     */
    public function __construct(string $cluster)
    {
        $this->cluster = $this->validateCluster($cluster);
    }

    /**
     * Get clustered categories collection.
     *
     * @return Collection
     */
    public function getCollection()
    {
        return $this->getRoot()->children()->defaultOrder()->get();
    }

    /**
     * Transform the categories collection into nested tree.
     *
     * @return Collection
     */
    public function getTree()
    {
        return $this->clusteredQuery()->defaultOrder()->get()->toTree();
    }

    /**
     * Get all siblings category at the given depth level.
     *
     * @return Collection
     */
    public function allInDepth(int $depth = 1)
    {
        return $this->clusteredQuery()
            ->withDepth()
            ->defaultOrder()
            ->get()
            ->where('depth', max(1, $depth))
            ->values();
    }

    /**
     * Create the root node of the current cluster if not exists.
     *
     * @return Category
     *
     * @throws CategorizableException
     */
    public function createRootOrFirst()
    {
        $rootNode = $this->getRoot();

        if (is_null($rootNode)) {
            $rootNode = (Categorization::getModel())::create([
                'name' => $this->cluster,
            ]);
        }

        return $rootNode;
    }

    /**
     * Create a child category of the given parent.
     *
     * @param  Category|int|null  $parent
     * @return Category
     *
     * @throws CategorizableException
     */
    public function create(array $attributes, $parent = null)
    {
        $root = $this->getRoot();

        if (is_null($parent)) {
            $parent = $root;
        }

        if (is_numeric($parent)) {
            $parent = $this->findById($parent) ?? throw CategorizableException::unknownCategory();
        }

        if (! $parent->is($root) && ! $parent->isDescendantOf($root)) {
            throw CategorizableException::unrelatedParent($parent, $root);
        }

        return (Categorization::getModel())::create($attributes, $parent);
    }

    /**
     * Find clustered child category by ID.
     *
     * @return Category|null
     */
    public function findById(int $id)
    {
        return $this->clusteredQuery()->whereKey($id)->first();
    }

    /**
     *  Find clustered child category by name.
     *
     * @return Category|null
     */
    public function findByName(string $name)
    {
        return $this->clusteredQuery()->whereName($name)->first();
    }

    /**
     *  Find clustered child category by slug.
     *
     * @return Category|null
     */
    public function findBySlug(string $slug)
    {
        return $this->clusteredQuery()->whereSlug($slug)->first();
    }

    /**
     * Determine particular cluster already has root node.
     *
     * @return bool
     */
    public function hasRoot()
    {
        return ! is_null($this->getRoot());
    }

    /**
     * Get the clustered category root node.
     *
     * @return Category|null
     */
    public function getRoot()
    {
        return static::baseQuery()
            ->whereIsRoot()
            ->whereName($this->cluster)
            ->first();
    }

    /**
     * Get and add clustered constraints query into the builder.
     *
     * @return QueryBuilder
     */
    public function clusteredQuery()
    {
        return static::baseQuery()->whereDescendantOf($this->getRoot());
    }

    /**
     * Validate model/cluster name.
     *
     * @return string
     *
     * @throws CategorizableException
     */
    protected function validateCluster(string $cluster)
    {
        if (! Categorization::hasModelOrCluster($cluster)) {
            throw CategorizableException::unknownCluster($cluster);
        }

        return Categorization::getClusterByModel($cluster) ?? $cluster;
    }

    /**
     * Get the query builder without clustered category constraints.
     *
     * @return QueryBuilder
     */
    public static function baseQuery()
    {
        return (Categorization::getModel())::query();
    }
}
