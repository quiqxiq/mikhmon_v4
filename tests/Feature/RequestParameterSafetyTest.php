<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/**
 * Guard against PHP 8 fatal errors from reading missing query parameters
 * without a default (e.g. ?hotspot=user-profiles without hotspot-user).
 */
final class RequestParameterSafetyTest extends TestCase
{
    public function testEntryFilesNeverAssignMissingGetValuesDirectly(): void
    {
        $root = dirname(__DIR__, 2);
        $files = [
            'public/index.php',
            'public/admin.php',
            'routes/web.php',
            'routes/admin.php',
        ];
        foreach ($files as $file) {
            $contents = (string)file_get_contents($root . '/' . $file);
            preg_match_all("/^.*\\\$_GET\\['[^']+'\\]\\s*;\\s*$/m", $contents, $matches);
            $this->assertSame([], $matches[0], $file . ' reads a GET parameter without a default: ' . implode(' | ', $matches[0]));
        }
    }

    public function testPublicEntriesUseDefaultsForGetReads(): void
    {
        $root = dirname(__DIR__, 2);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/public', \FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }
            $contents = (string)file_get_contents($file->getPathname());
            preg_match_all("/^.*\\\$_GET\\['[^']+'\\]\\s*;\\s*$/m", $contents, $matches);
            $relative = substr($file->getPathname(), strlen($root) + 1);
            $this->assertSame([], $matches[0], $relative . ' reads a GET parameter without a default');
        }
    }
}
