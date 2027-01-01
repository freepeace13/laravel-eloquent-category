<?php

namespace EloquentCategory\Exceptions;

use Exception;
use Illuminate\Database\Eloquent\Model;

class CategorizableException extends Exception
{
    public static function unknownCluster(string $cluster)
    {
        return new self('Unknown cluster named '.$cluster.'.');
    }

    public static function unknownCategory()
    {
        return new self('The given category does not exist in this cluster.');
    }

    public static function unrelatedParent(object $parent, object $root)
    {
        return new self('Category '.$parent->id.' does not belong to '.$root->name.' categories.');
    }

    public static function unassignable(object $category, Model $model)
    {
        return new self('Category '.$category->id.' cannot be assigned to '.get_class($model).'::'.$model->getKey());
    }
}
