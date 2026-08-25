<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Blog\Models\PostCategory;
use App\Domain\Catalog\Models\Category;
use Illuminate\Database\Seeder;

/** The hierarchical taxonomy of master prompt §5, plus the blog's own categories. */
class CategorySeeder extends Seeder
{
    /**
     * Top-level activity categories: name, accent colour, icon key, children.
     *
     * The icon key resolves to an inline SVG in the ui.category-icon component, and the
     * accent colour tints both the homepage strip and the badge on that category's cards.
     */
    private const TREE = [
        ['Adventure', '#e2622c', 'adventure', ['Quad Biking', 'Camel Riding', 'Hot Air Balloon', 'Buggy & Off-road']],
        ['Cultural', '#8b5cf6', 'cultural', ['Museums', 'Historical Sites', 'Medina Walks', 'Moroccan Heritage']],
        ['Food & Drink', '#e0a52b', 'food', ['Cooking Classes', 'Food Tours', 'Rooftop Dining']],
        ['Day Trips', '#2f9e8f', 'day-trips', ['Desert', 'Mountains', 'Coast', 'Waterfalls']],
        ['Wellness', '#d1568a', 'wellness', ['Hammam', 'Spa', 'Massage']],
        ['Shopping', '#4b7bd4', 'shopping', ['Souks', 'Leather', 'Carpets', 'Handicrafts']],
        ['Nightlife', '#7c5cd6', 'nightlife', ['Bars & Rooftops', 'Live Music']],
        ['Family', '#3aa04a', 'family', ['With Toddlers', 'With Teenagers']],
        ['Free Activities', '#5b7083', 'free', []],
    ];

    private const BLOG_CATEGORIES = [
        ['Things to Do', 'Ideas and shortlists for filling your days.'],
        ['Travel Tips', 'Practical advice for getting around, staying safe and spending well.'],
        ['Itineraries', 'Day-by-day plans, from one day to a week.'],
        ['Food & Drink', 'What to eat, where to eat it and what things should cost.'],
        ['Where to Stay', 'Neighbourhoods, riads and hotels compared.'],
        ['Guides', 'In-depth guides to the city and its surroundings.'],
    ];

    public function run(): void
    {
        foreach (self::TREE as $position => [$name, $colour, $icon, $children]) {
            $parent = Category::updateOrCreate(
                ['slug' => str($name)->slug()->value()],
                [
                    'name' => ['en' => $name],
                    'short_description' => ['en' => "The best {$name} experiences in Marrakech."],
                    'type' => 'activity',
                    'accent_colour' => $colour,
                    'icon' => $icon,
                    'position' => $position,
                    'is_active' => true,
                    'show_in_nav' => true,
                ],
            );

            foreach ($children as $childPosition => $child) {
                Category::updateOrCreate(
                    ['slug' => str($child)->slug()->value()],
                    [
                        'parent_id' => $parent->id,
                        'name' => ['en' => $child],
                        'type' => 'activity',
                        'accent_colour' => $colour,
                        // Children inherit the parent's icon so a child category still
                        // renders correctly anywhere the strip is reused.
                        'icon' => $icon,
                        'position' => $childPosition,
                        'is_active' => true,
                    ],
                );
            }
        }

        foreach (self::BLOG_CATEGORIES as $position => [$name, $description]) {
            PostCategory::updateOrCreate(
                ['slug' => str($name)->slug()->value()],
                [
                    'name' => ['en' => $name],
                    'description' => ['en' => $description],
                    'position' => $position,
                    'is_active' => true,
                ],
            );
        }
    }
}
