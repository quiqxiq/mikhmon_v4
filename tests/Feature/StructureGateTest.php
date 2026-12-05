<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/**
 * Enforces the Phase 6 target layout (public-only entries, thin shims).
 */
final class StructureGateTest extends TestCase
{
    public function testRepositoryMatchesTargetStructure(): void
    {
        if (!defined('MIKHMON_STRUCTURE_GATE_TEST')) {
            define('MIKHMON_STRUCTURE_GATE_TEST', true);
        }
        require_once dirname(__DIR__, 2) . '/tools/check-structure.php';

        $errors = mikhmon_structure_errors(dirname(__DIR__, 2));
        $this->assertSame([], $errors, "structure gate errors:\n- " . implode("\n- ", $errors));
    }
}
