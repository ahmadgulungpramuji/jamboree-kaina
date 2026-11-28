<?php

declare(strict_types=1);

namespace App\Services;

class TemplateRenderer
{
    /**
     * Render template string safely by replacing whitelisted placeholders.
     *
     * @param  array<string, string|int|null>  $variables
     */
    public function render(string $template, array $variables): string
    {
        $replacements = [];

        foreach ($variables as $key => $value) {
            $formattedKey = '{{'.$key.'}}';
            $replacements[$formattedKey] = (string) ($value ?? '');
        }

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
}
