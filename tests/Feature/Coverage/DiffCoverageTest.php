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
        ];
    }

    #[DataProvider('invalidArguments')]
    public function test_rejects_invalid_arguments_before_running_tests(array $arguments): void
    {
        $process = new Process([PHP_BINARY, 'scripts/diff-coverage.php', ...$arguments], dirname(__DIR__, 3));

        $this->assertSame(2, $process->run());
        $this->assertStringContainsString('Usage:', $process->getErrorOutput());
    }
}
