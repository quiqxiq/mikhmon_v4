<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/**
 * Guards against the classic refactor bug: a route table instantiates a
 * controller without importing it (fatal only at runtime).
 */
final class RouteControllerImportTest extends TestCase
{
    public function testRouteFilesImportEveryControllerTheyInstantiate(): void
    {
        $root = dirname(__DIR__, 2);
        $controllerDir = $root . '/app/Http/Controllers';
        $fqcns = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($controllerDir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file->isFile() || !str_ends_with($file->getFilename(), 'Controller.php')) {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($controllerDir) + 1);
            $class = str_replace(['/', '.php'], ['\\', ''], $relative);
            $fqcns[$file->getBasename('.php')] = 'App\\Http\\Controllers\\' . $class;
        }
        foreach (['routes/web.php', 'routes/admin.php'] as $file) {
            $contents = (string)file_get_contents($root . '/' . $file);
            preg_match_all('/new\s+([A-Za-z0-9_]+Controller)\s*\(/', $contents, $matches);
            foreach (array_unique($matches[1]) as $class) {
                $this->assertArrayHasKey($class, $fqcns, $file . ' instantiates unknown controller ' . $class);
                $expected = 'use ' . $fqcns[$class] . ';';
                $this->assertStringContainsString(
                    $expected,
                    $contents,
                    $file . ' instantiates ' . $class . ' without importing it (expected ' . $expected . ')',
                );
            }
        }
    }
}
