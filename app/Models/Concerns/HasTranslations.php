<?php

namespace App\Models\Concerns;

trait HasTranslations
{
    public function translate(string $attribute, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $translations = $this->getAttribute($attribute);

        if (! is_array($translations)) {
            return (string) ($translations ?? '');
        }

        return (string) ($translations[$locale]
            ?? $translations['en']
            ?? $translations['fr']
            ?? $translations['ar']
            ?? reset($translations)
            ?: '');
    }
}
