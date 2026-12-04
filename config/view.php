<?php

declare(strict_types=1);

/*
 * Blade view configuration.
 *
 * Paths are relative to the application root (see App\Support\Config::baseDir).
 */
return [
    'paths' => [
        'resources/views',
    ],
    'compiled' => 'storage/framework/views',
    'extensions' => [
        'blade.php',
        'php',
    ],
];
