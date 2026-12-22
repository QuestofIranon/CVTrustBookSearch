<?php

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/DiffCoverage.php';

chdir(dirname(__DIR__));

function gitOutput(string ...$args): string
{
    return (new Process(['git', ...$args]))->mustRun()->getOutput();
}

function commitId(string $ref): string
{
    return trim(gitOutput('rev-parse', '--verify', '--end-of-options', $ref.'^{commit}'));
}

function runFrontendTests(string $dir): void
{
    $packages = static fn (string $path) => json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR)['packages'];
    if (file_get_contents('package.json') !== file_get_contents("$dir/package.json") ||
        $packages('package-lock.json') !== $packages("$dir/package-lock.json")) {
        throw new RuntimeException('The revision has different npm dependencies. Use a checkout with matching dependencies.');
    }
    if (! is_file('node_modules/.bin/vitest')) {
        throw new RuntimeException('Install npm dependencies before running the frontend tests.');
    }

    symlink(realpath('node_modules'), "$dir/node_modules");
    $tests = new Process(['npm', 'test', '--', 'resources/js/Tests', '--no-cache'], $dir);
    $tests->setTimeout(null)->mustRun();
    echo $tests->getOutput();
}

function revisionCoverage(string $dir): SimpleXMLElement
{
    foreach (['composer.json', 'composer.lock'] as $file) {
        if (file_get_contents($file) !== file_get_contents("$dir/$file")) {
            throw new RuntimeException("The revision has a different $file. Use a checkout with matching dependencies.");
        }
    }

    // Composer resolves the application relative to its loader. Only share third-party packages.
    mkdir("$dir/vendor");
    (new Process(['cp', '-R', 'vendor/autoload.php', 'vendor/composer', 'vendor/bin', "$dir/vendor"]))->mustRun();
    foreach (glob('vendor/*', GLOB_ONLYDIR) as $package) {
        if (! is_dir("$dir/$package")) {
            symlink(realpath($package), "$dir/$package");
        }
    }
    if (is_file('public/build/manifest.json')) {
        mkdir("$dir/public/build");
        copy('public/build/manifest.json', "$dir/public/build/manifest.json");
    }

    $tests = new Process([PHP_BINARY, 'vendor/bin/phpunit', '--coverage-clover', 'coverage.xml'], $dir, [
        'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => ':memory:',
    ]);
    $tests->setTimeout(null)->mustRun();
    if (! is_file("$dir/coverage.xml")) {
        throw new RuntimeException('PHPUnit produced no coverage. Enable PCOV or Xdebug coverage.');
    }

    return simplexml_load_file("$dir/coverage.xml", options: LIBXML_NONET);
}

function runDiffCoverage(array $argv): int
{
    $phpOnly = end($argv) === '--php-only';
    if ($phpOnly) {
        array_pop($argv);
    }
    $revision = $argv[1] ?? 'HEAD';
    $refs = explode('...', $revision);
    if (count($argv) > 3 || count($refs) > 2 || in_array('', $refs, true) || str_starts_with($revision, '-') ||
        ! preg_match('/^--min=(\d+(?:\.\d+)?)$/D', $argv[2] ?? '--min=0', $match) || $match[1] > 100) {
        throw new InvalidArgumentException('Usage: php scripts/diff-coverage.php [commit|base...target] [--min=percent] [--php-only]');
    }
    $target = commitId(end($refs));
    $args = count($refs) === 1
        ? ['show', '--format=', '--root', '--diff-merges=first-parent', $target]
        : ['diff', commitId($refs[0]).'...'.$target];
    $patch = gitOutput('-c', 'core.quotePath=false', ...array_merge($args, [
        '--no-color', '--no-ext-diff', '--no-textconv', '--dst-prefix=b/', '--unified=0',
        '--inter-hunk-context=0', '--find-renames', '--', 'app/*.php',
    ]));
    $changed = DiffCoverage::changedLines($patch);
    $dir = sys_get_temp_dir().'/diff-coverage-'.bin2hex(random_bytes(12));
    if (! mkdir($dir, 0700)) {
        throw new RuntimeException('Cannot create temporary test directory.');
    }
    try {
        echo "Validating $revision (".substr($target, 0, 8).")...\n";
        gitOutput('archive', '--format=zip', "--output=$dir/source.zip", $target);
        (new Process(['unzip', '-q', 'source.zip'], $dir))->mustRun();
        if (! $phpOnly) {
            runFrontendTests($dir);
        }
        if (! $changed) {
            echo "No changed PHP lines in app/.\n";

            return 0;
        }

        echo "Running PHPUnit for changed PHP lines...\n";

        return DiffCoverage::report($changed, revisionCoverage($dir), $dir, (float) $match[1]);
    } finally {
        (new Filesystem)->deleteDirectory($dir);
    }
}

try {
    exit(runDiffCoverage($argv));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage()."\n");
    exit(2);
}
