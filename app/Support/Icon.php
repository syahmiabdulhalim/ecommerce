<?php

namespace App\Support;

/** The line icon set shared by Blade (<x-icon>) and Vue (Icon.vue): resources/icons.json. */
class Icon
{
    private static ?array $paths = null;

    public static function path(string $name): string
    {
        self::$paths ??= json_decode(file_get_contents(resource_path('icons.json')), true);

        return self::$paths[$name] ?? throw new \InvalidArgumentException("Unknown icon: $name");
    }
}
