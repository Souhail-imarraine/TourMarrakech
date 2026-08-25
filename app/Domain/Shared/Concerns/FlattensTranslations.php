<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

/**
 * Presents translatable attributes as the current locale's value in array output.
 *
 * spatie/laravel-translatable returns the plain string from `$model->title`, but leaves
 * `attributesToArray()` as the raw locale map (`['en' => '…']`). Filament fills its forms
 * from `attributesToArray()`, so without this every translatable field on every edit
 * screen receives an array instead of a string — which breaks text inputs, tag inputs and
 * repeater item labels alike.
 *
 * Flattening here rather than per-field is deliberate: there are dozens of translatable
 * fields across the admin, and a per-field fix is one omission away from another 500.
 *
 * Writing is unaffected. Assigning a string still goes through spatie's setAttribute,
 * which sets the current locale and leaves other translations intact — so this stays
 * correct once French, Arabic and Spanish are enabled.
 */
trait FlattensTranslations
{
    public function attributesToArray(): array
    {
        $attributes = parent::attributesToArray();

        foreach ($this->getTranslatableAttributes() as $attribute) {
            if (array_key_exists($attribute, $attributes)) {
                // useFallbackLocale: a record translated only into English still shows
                // its English text when editing in another locale, rather than a blank.
                $attributes[$attribute] = $this->getTranslation($attribute, app()->getLocale(), true);
            }
        }

        return $attributes;
    }
}
