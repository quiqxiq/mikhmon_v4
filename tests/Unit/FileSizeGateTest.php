<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../tools/check-file-size.php';

/**
 * Keeps the readability promise: application files must stay small enough to
 * read in one sitting. The same gate runs from `composer qa`.
 */
final class FileSizeGateTest extends TestCase
{
    public function testTargetFilesRespectSizeLimits(): void
    {
        $violations = mikhmon_file_size_violations(dirname(__DIR__, 2));
        $details = '';
        foreach ($violations as $violation) {
            $details .= sprintf(
                "\n - %s: %d lines (limit %d)",
                $violation['file'],
                $violation['lines'],
                $violation['limit'],
            );
        }
        $this->assertSame([], $violations, 'Split these oversized files:' . $details);
    }

    public function testThirdPartyLibraryIsAllowlisted(): void
    {
        $class = mikhmon_file_size_classify('bootstrap/legacy/routeros_api.class.php');
        $this->assertSame('allowlist', $class['scope']);
        $this->assertNull($class['limit']);
    }

    public function testMissingDirectoryDoesNotBreakCollection(): void
    {
        $this->assertSame([], mikhmon_file_size_collect('/nonexistent-mikhmon-root'));
    }
}
