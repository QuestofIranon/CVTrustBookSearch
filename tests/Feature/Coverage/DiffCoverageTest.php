<?php

namespace Tests\Feature\Coverage;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class DiffCoverageTest extends TestCase
{
    public static function invalidArguments(): array
    {
        return [
            'missing target' => [['main...']],
            'ambiguous comparison' => [['main...HEAD...HEAD']],
            'invalid minimum' => [['HEAD', '--min=101']],
            'unknown option' => [['HEAD', '--unknown']],
            'duplicate PHP-only option' => [['HEAD', '--php-only', '--php-only']],
            'invalid PHP-only minimum' => [['HEAD', '--min=101', '--php-only']],
        ];
    }

    public function test_php_only_skips_vitest_for_an_empty_diff(): void
    {
        $root = dirname(__DIR__, 3);
        if (! file_exists($root.'/.git')) {
            $this->markTestSkipped('Revision exports have no Git history.');
        }

        $process = new Process([PHP_BINARY, 'scripts/diff-coverage.php', 'HEAD...HEAD', '--min=80', '--php-only'], $root);
        $this->assertSame(0, $process->run(), $process->getErrorOutput());
        $this->assertStringContainsString('No changed PHP lines', $process->getOutput());
        $this->assertStringNotContainsString('vitest', strtolower($process->getOutput()));
    }

    #[DataProvider('invalidArguments')]
    public function test_rejects_invalid_arguments_before_running_tests(array $arguments): void
    {
        $process = new Process([PHP_BINARY, 'scripts/diff-coverage.php', ...$arguments], dirname(__DIR__, 3));

        $this->assertSame(2, $process->run());
        $this->assertStringContainsString('Usage:', $process->getErrorOutput());
    }
}
