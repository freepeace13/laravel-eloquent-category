<?php

namespace EloquentCategory\Tests\Fixtures;

use EloquentCategory\CategorizableTrait;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use CategorizableTrait;

    protected $guarded = [];

    public $timestamps = false;
}
