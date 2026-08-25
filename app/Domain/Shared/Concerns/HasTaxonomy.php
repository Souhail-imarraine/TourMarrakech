<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Tag;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasTaxonomy
{
    public function categories(): MorphToMany
    {
        return $this->morphToMany(Category::class, 'categorizable')
            ->withPivot('is_primary')
            ->orderBy('categories.position');
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    /**
     * The category that owns this item's breadcrumb trail. Falls back to the first
     * attached category so breadcrumbs never break if nobody set the primary flag.
     */
    public function primaryCategory(): ?Category
    {
        $categories = $this->relationLoaded('categories') ? $this->categories : $this->categories()->get();

        return $categories->firstWhere('pivot.is_primary', true) ?? $categories->first();
    }
}
