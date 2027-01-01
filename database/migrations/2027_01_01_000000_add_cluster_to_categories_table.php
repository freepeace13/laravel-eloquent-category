<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Make slugs unique per cluster instead of across the whole table.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('cluster')->nullable();
        });

        foreach (DB::table('categories')->whereNull('parent_id')->get() as $root) {
            DB::table('categories')
                ->whereBetween('_lft', [$root->_lft, $root->_rgt])
                ->update(['cluster' => $root->name]);
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->unique(['cluster', 'slug']);
        });
    }

    /**
     * Slugs shared by several clusters get the category ID appended, because
     * they have to be unique across the whole table again.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['cluster', 'slug']);
        });

        $firstIds = DB::table('categories')->groupBy('slug')->selectRaw('min(id) as id')->pluck('id')->flip();

        foreach (DB::table('categories')->get(['id', 'slug']) as $category) {
            if (! $firstIds->has($category->id)) {
                DB::table('categories')
                    ->where('id', $category->id)
                    ->update(['slug' => $category->slug.'-'.$category->id]);
            }
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('slug');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('cluster');
        });
    }
};
