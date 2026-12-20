<?php

declare(strict_types=1);

namespace Oikaze\Soyokaze;

/**
 * Unified diff of GeneratedFile contents against the files on disk (M47):
 * used by the Soyokaze Web UI dry-run preview to show what `apply()`
 * would add or change before anything is written.
 */
final class FileDiff
{
    /**
     * One diff entry per generated file.
     *
     * @param list<GeneratedFile> $files
     * @return list<array<string, string>>
     *   each row: path, status (new|modified|unchanged) and — for modified — hunks
     */
    public static function summarize(array $files): array
    {
        $rows = [];
        foreach ($files as $file) {
            $existing = $file->existsOnDisk() ? (string) file_get_contents($file->path) : null;
            $status = $existing === null ? 'new' : ($existing === $file->content ? 'unchanged' : 'modified');
            $row = [
                'path' => $file->path,
                'status' => $status,
            ];
            if ($status === 'modified') {
                /** @var string $existing */
                $row['hunks'] = self::diff($existing, $file->content);
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Compact unified diff (-/+/context) between old and new content.
     */
    public static function diff(string $old, string $new): string
    {
        $oldLines = preg_split("/\r\n|\n/", $old) ?: [];
        $newLines = preg_split("/\r\n|\n/", $new) ?: [];

        // naive LCS via longest common subsequence (file sizes here are small)
        $m = count($oldLines);
        $n = count($newLines);
        $lcs = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));
        for ($i = $m - 1; $i >= 0; $i--) {
            for ($j = $n - 1; $j >= 0; $j--) {
                $lcs[$i][$j] = $oldLines[$i] === $newLines[$j]
                    ? $lcs[$i + 1][$j + 1] + 1
                    : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }

        $out = [];
        $i = 0;
        $j = 0;
        while ($i < $m && $j < $n) {
            if ($oldLines[$i] === $newLines[$j]) {
                $out[] = '  ' . self::truncate($oldLines[$i]);
                $i++;
                $j++;
                continue;
            }
            if ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
                $out[] = '- ' . self::truncate($oldLines[$i]);
                $i++;
                continue;
            }
            $out[] = '+ ' . self::truncate($newLines[$j]);
            $j++;
        }
        while ($i < $m) {
            $out[] = '- ' . self::truncate($oldLines[$i]);
            $i++;
        }
        while ($j < $n) {
            $out[] = '+ ' . self::truncate($newLines[$j]);
            $j++;
        }

        return implode("\n", $out);
    }

    private static function truncate(string $line): string
    {
        return mb_strlen($line) > 160 ? mb_substr($line, 0, 160) . '…' : $line;
    }
}
