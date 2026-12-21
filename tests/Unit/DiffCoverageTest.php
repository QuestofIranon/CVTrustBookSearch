<?php

namespace Tests\Unit;

use DiffCoverage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SimpleXMLElement;

require_once __DIR__.'/../../scripts/DiffCoverage.php';

class DiffCoverageTest extends TestCase
{
    public function test_parses_only_new_side_lines_from_zero_context_hunks(): void
    {
        $patch = <<<'DIFF'
        +++ b/app/One.php
        @@ -1 +1 @@
        @@ -5,2 +5,0 @@
        @@ -9,0 +8,2 @@ public function example()
        +++ b/app/Two.php
        @@ -0,0 +1 @@
        +++ /dev/null
        @@ -1,4 +0,0 @@
        DIFF;

        $this->assertSame([
            'app/One.php' => [1 => true, 8 => true, 9 => true],
            'app/Two.php' => [1 => true],
        ], DiffCoverage::changedLines($patch));
    }

    public static function thresholds(): array
    {
        return [
            'meets minimum' => [75, 0, ''],
            'below minimum' => [75.1, 1, "Coverage is below the required 75.1%.\n"],
        ];
    }

    #[DataProvider('thresholds')]
    public function test_weights_changed_statements_and_lists_missed_lines(float $min, int $status, string $message): void
    {
        $coverage = new SimpleXMLElement(<<<'XML'
        <coverage><project><package>
            <file name="/repo/app/One.php">
                <line num="1" type="method" count="0"/>
                <line num="2" type="stmt" count="1"/>
                <line num="3" type="stmt" count="0"/>
            </file>
            <file name="/repo/app/Two.php">
                <line num="1" type="stmt" count="0"/>
                <line num="2" type="stmt" count="2"/>
                <line num="3" type="stmt" count="1"/>
            </file>
        </package></project></coverage>
        XML);
        $changes = DiffCoverage::changedLines("+++ b/app/One.php\n@@ -1 +1,2 @@\n+++ b/app/Two.php\n@@ -0,0 +1,3 @@");

        $this->expectOutputString("app/One.php  1/1 (100.0%)\napp/Two.php  2/3 (66.7%)  Uncovered lines: 1\nTotal  3/4 (75.0%)\n".$message);
        $this->assertSame($status, DiffCoverage::report($changes, $coverage, '/repo', $min));
    }

    public function test_non_executable_changes_have_no_coverage_percentage(): void
    {
        $coverage = new SimpleXMLElement('<coverage><file name="/repo/app/One.php"/></coverage>');

        $this->expectOutputString("No changed executable PHP lines in app/.\n");
        $this->assertSame(0, DiffCoverage::report(['app/One.php' => [1 => true]], $coverage, '/repo', 100));
    }

    public function test_missing_file_in_coverage_report_is_an_error(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing PHPUnit coverage for app/One.php');
        DiffCoverage::report(['app/One.php' => [1 => true]], new SimpleXMLElement('<coverage/>'), '/repo', 0);
    }
}
