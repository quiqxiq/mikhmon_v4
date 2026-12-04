<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Config;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Engines\PhpEngine;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;

/**
 * Wires the standalone Blade engine (illuminate/view) without the Laravel
 * framework. Views live in resources/views, compiled templates in
 * storage/framework/views.
 */
final class ViewServiceProvider
{
    private static ?Factory $factory = null;

    /** @return array<string,mixed> */
    private static function config(): array
    {
        $path = Config::baseDir() . '/config/view.php';
        if (!is_file($path)) {
            return [];
        }
        $config = require $path;
        return is_array($config) ? $config : [];
    }

    public static function factory(): Factory
    {
        if (self::$factory instanceof Factory) {
            return self::$factory;
        }

        $config = self::config();
        $files = new Filesystem();

        $paths = [];
        foreach ((array)($config['paths'] ?? ['resources/views']) as $path) {
            $paths[] = Config::baseDir() . '/' . ltrim((string)$path, '/');
        }
        $compiled = Config::baseDir() . '/' . ltrim((string)($config['compiled'] ?? 'storage/framework/views'), '/');
        if (!is_dir($compiled)) {
            @mkdir($compiled, 0775, true);
        }

        $compiler = new BladeCompiler($files, $compiled);
        $compiler->directive('csrf', static function (): string {
            return '<?php echo \App\Http\Csrf::field(); ?>';
        });

        $resolver = new EngineResolver();
        $resolver->register('blade', static function () use ($compiler, $files): CompilerEngine {
            return new CompilerEngine($compiler, $files);
        });
        $resolver->register('php', static function () use ($files): PhpEngine {
            return new PhpEngine($files);
        });

        $finder = new FileViewFinder($files, $paths, (array)($config['extensions'] ?? ['blade.php', 'php']));
        $container = new Container();

        $factory = new Factory($resolver, $finder, new Dispatcher($container));
        $factory->setContainer($container);

        self::$factory = $factory;
        return $factory;
    }

    public static function boot(): void
    {
        $factory = self::factory();
        $factory->share([
            'app_name' => 'MIKHMON',
            'app_version' => self::version(),
        ]);
        $factory->share('t', static function (string $key, $default = null) {
            return \App\Support\Translator::get($key, $default);
        });
    }

    private static function version(): string
    {
        $path = Config::baseDir() . '/verson.txt';
        if (!is_file($path)) {
            return 'v5.0.0';
        }
        $data = json_decode((string)@file_get_contents($path), true);
        if (!is_array($data) || !isset($data['version'])) {
            return 'v5.0.0';
        }
        return (string)$data['version'];
    }
}
