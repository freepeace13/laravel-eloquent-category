<?php

namespace EloquentCategory;

use Illuminate\Database\Eloquent\Model;

class Categorization
{
    /**
     * The pivot table between categories and categorizable models.
     */
    public const TABLE = 'categorizations';

    /**
     * Get the class model of categorizable.
     *
     * @return string
     */
    public static function getModel()
    {
        return config('category.model');
    }

    /**
     * Get all configured clusters.
     *
     * @return array
     */
    public static function getClusters()
    {
        return config('category.clusters');
    }

    /**
     * Determine the given cluster/model is configured.
     *
     * @return bool
     */
    public static function hasModelOrCluster(string $cluster)
    {
        return static::hasModel($cluster) || static::hasCluster($cluster);
    }

    /**
     * Determine given cluster name is configured.
     *
     * @return bool
     */
    public static function hasCluster(string $name)
    {
        return ! is_null(static::getModelByCluster($name));
    }

    /**
     * Determine the given model is configured.
     *
     * @param  Model|string  $model
     * @return bool
     */
    public static function hasModel($model)
    {
        if (is_object($model)) {
            $model = get_class($model);
        }

        return ! is_null(static::getClusterByModel($model));
    }

    /**
     * Get the cluster name by the given model
     *
     * @param  Model|string  $model
     * @return string|null
     */
    public static function getClusterByModel($model)
    {
        $clusters = config('category.clusters');

        if (is_object($model)) {
            $model = get_class($model);
        }

        foreach ($clusters as $name => $config) {
            if (is_a($config['model'], $model, true)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Get the model class of the given cluster.
     *
     * @return string|null
     */
    public static function getModelByCluster(string $name)
    {
        $clusters = config('category.clusters');

        if (array_key_exists($name, $clusters)) {
            return $clusters[$name]['model'];
        }

        return null;
    }
}
