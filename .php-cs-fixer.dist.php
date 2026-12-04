<?php

declare(strict_types=1);

/**
 * PHP-CS-Fixer configuration (PSR-12 + strict types for the new architecture).
 *
 * Only directories that exist are scanned so the configuration is valid while
 * the refactor is in progress (Phase 0: tools/config only; Phase 1+: app,
 * bootstrap, config, routes, tests).
 */

$directories = array_values(array_filter(
    array(
        __DIR__ . '/app',
        __DIR__ . '/bootstrap',
        __DIR__ . '/config',
        __DIR__ . '/routes',
        __DIR__ . '/tests',
        __DIR__ . '/tools',
    ),
    static function (string $directory): bool {
        return is_dir($directory);
    }
));

$finder = PhpCsFixer\Finder::create()
    ->files()
    ->in($directories)
    ->exclude(array('tmp', 'fixtures', 'routes'))
    ->notPath('tmp');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setUsingCache(true)
    ->setCacheFile(__DIR__ . '/tests/tmp/.php-cs-fixer.cache')
    ->setRules(array(
        '@PSR12' => true,
        'declare_strict_types' => true,
        'array_syntax' => array('syntax' => 'short'),
        'binary_operator_spaces' => array('default' => 'single_space'),
        'concat_space' => array('spacing' => 'one'),
        'no_unused_imports' => true,
        'ordered_imports' => array('sort_algorithm' => 'alpha'),
        'single_quote' => true,
        'trailing_comma_in_multiline' => array('elements' => array('arrays', 'arguments', 'parameters')),
    ))
    ->setFinder($finder);
