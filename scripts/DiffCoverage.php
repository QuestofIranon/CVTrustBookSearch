<?php

class DiffCoverage
{
    public static function changedLines(string $patch): array
    {
        $changed = [];
        foreach (explode("\n", $patch) as $line) {
            if (str_starts_with($line, '+++ ')) {
                $path = rtrim(substr($line, 4), "\t\r");
                if (str_starts_with($path, '"')) {
                    $path = stripcslashes(substr($path, 1, -1));
                }
                $path = substr($path, 2);
            } elseif (preg_match('/^@@ -\d+(?:,\d+)? \+(\d+)(?:,(\d+))? @@/', $line, $match)) {
                $start = (int) $match[1];
                $count = (int) ($match[2] ?? 1);
                for ($i = $start; $i < $start + $count; $i++) {
                    $changed[$path][$i] = true;
                }
            }
        }

        return $changed;
    }

    public static function report(array $changed, SimpleXMLElement $coverage, string $root, float $minimum): int
    {
        $total = $covered = 0;
        foreach ($coverage->xpath('//file') as $file) {
            if (! str_starts_with((string) $file['name'], $root.'/')) {
                continue;
            }
            $path = substr((string) $file['name'], strlen($root) + 1);
            if (! isset($changed[$path])) {
                continue;
            }

            $lines = 0;
            $missed = [];
            foreach ($file->xpath('line[@type="stmt"]') as $line) {
                $number = (int) $line['num'];
                if (isset($changed[$path][$number])) {
                    $lines++;
                    if ((int) $line['count'] === 0) {
                        $missed[] = $number;
                    }
                }
            }
            unset($changed[$path]);
            if ($lines) {
                $hits = $lines - count($missed);
                $covered += $hits;
                $total += $lines;
                $detail = $missed ? '  Uncovered lines: '.implode(', ', $missed) : '';
                printf("%s  %d/%d (%.1f%%)%s\n", $path, $hits, $lines, 100 * $hits / $lines, $detail);
            }
        }

        if ($changed) {
            throw new RuntimeException('Missing PHPUnit coverage for '.implode(', ', array_keys($changed)));
        }
        if (! $total) {
            echo "No changed executable PHP lines in app/.\n";

            return 0;
        }

        $percent = 100 * $covered / $total;
        printf("Total  %d/%d (%.1f%%)\n", $covered, $total, $percent);
        if ($percent < $minimum) {
            echo "Coverage is below the required {$minimum}%.\n";

            return 1;
        }

        return 0;
    }
}
