<?php
if (!defined('ABSPATH')) {
    exit;
}

class FileScanner
{
    private const MAX_FILE_SIZE = 5242880; // 5MB guardrail to skip very large files.
    /** @var array<int,string> */
    private array $excludedBases = [];

    public function __construct()
    {
        if (function_exists('wp_get_upload_dir')) {
            $uploads = wp_get_upload_dir();
            $basedir = $uploads['basedir'] ?? '';
            if (!empty($basedir) && is_dir($basedir)) {
                $this->excludedBases[] = rtrim($basedir, '/\\') . DIRECTORY_SEPARATOR;
            }
        }

        if (defined('STRING_REPLACER_BACKUP_DIR') && is_dir(STRING_REPLACER_BACKUP_DIR)) {
            $this->excludedBases[] = rtrim(STRING_REPLACER_BACKUP_DIR, '/\\') . DIRECTORY_SEPARATOR;
        }

        if (defined('STRING_REPLACER_LOG_FILE')) {
            $logDir = dirname(STRING_REPLACER_LOG_FILE);
            if (is_dir($logDir)) {
                $this->excludedBases[] = rtrim($logDir, '/\\') . DIRECTORY_SEPARATOR;
            }
        }
    }

    /**
     * Search for a needle within the provided directories.
     *
     * @param string $needle The string to search for.
     * @param array  $directories List of directory paths to scan.
     *
     * @return array<int, array{path:string,line:int,offset:int,abs_offset:int,length:int,snippet:string}>
     */
    public function search(string $needle, array $directories): array
    {
        $needle = trim($needle);
        if ($needle === '') {
            return [];
        }

        $results = [];
        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                continue;
            }
            $this->scanDirectory($directory, $needle, $results);
        }

        return $results;
    }

    /**
     * Recursively scan a directory and collect matches.
     *
     * @param string $directory
     * @param string $needle
     * @param array  $results
     */
    private function scanDirectory(string $directory, string $needle, array &$results): void
    {
        try {
            $excludedBases = $this->excludedBases;

            $iterator = new RecursiveIteratorIterator(
                new RecursiveCallbackFilterIterator(
                    new RecursiveDirectoryIterator(
                        $directory,
                        FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS
                    ),
                    static function (SplFileInfo $current) use ($excludedBases): bool {
                        if ($current->isDir()) {
                            $excluded = [
                                '.git',
                                '.svn',
                                '.hg',
                                'node_modules',
                                'vendor',
                                'cache',
                            ];

                            $path = $current->getPathname();
                            foreach ($excludedBases as $base) {
                                if ($base !== '' && str_starts_with($path, $base)) {
                                    return false;
                                }
                            }

                            return !in_array($current->getFilename(), $excluded, true);
                        }

                        $path = $current->getPathname();
                        foreach ($excludedBases as $base) {
                            if ($base !== '' && str_starts_with($path, $base)) {
                                return false;
                            }
                        }

                        return true;
                    }
                ),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
        } catch (UnexpectedValueException $e) {
            return;
        }

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            if ($file->getSize() > self::MAX_FILE_SIZE) {
                continue;
            }

            $path = $file->getPathname();

            if ($this->isBinary($path)) {
                continue;
            }

            $this->scanFile($path, $needle, $results);
        }
    }

    /**
     * Scan a single file for occurrences of the needle.
     *
     * @param string $path
     * @param string $needle
     * @param array  $results
     */
    private function scanFile(string $path, string $needle, array &$results): void
    {
        $handle = @fopen($path, 'r');
        if (!$handle) {
            return;
        }

        $lineNumber = 0;
        while (($line = fgets($handle)) !== false) {
            $lineNumber++;
            $lineStart = ftell($handle) - strlen($line);

            $this->collectOccurrencesForLine(
                $line,
                $needle,
                $path,
                $lineNumber,
                $lineStart,
                $results
            );
        }

        fclose($handle);
    }

    /**
     * Collect all occurrences on a single line.
     *
     * @param string $line
     * @param string $needle
     * @param string $path
     * @param int    $lineNumber
     * @param int    $lineStartOffset
     * @param array  $results
     */
    private function collectOccurrencesForLine(
        string $line,
        string $needle,
        string $path,
        int $lineNumber,
        int $lineStartOffset,
        array &$results
    ): void {
        $pos = 0;
        $needleLengthChars = mb_strlen($needle, 'UTF-8');
        $needleLengthBytes = mb_strlen($needle, '8bit');

        while (($matchPos = mb_stripos($line, $needle, $pos, 'UTF-8')) !== false) {
            $prefix = mb_substr($line, 0, $matchPos, 'UTF-8');
            $byteOffsetInLine = mb_strlen($prefix, '8bit');
            $absoluteOffset = $lineStartOffset + $byteOffsetInLine;

            $results[] = [
                'path' => $path,
                'line' => $lineNumber,
                'offset' => $matchPos,
                'abs_offset' => $absoluteOffset,
                'length' => $needleLengthBytes,
                'snippet' => $this->buildSnippet($line, $needle, $matchPos),
            ];

            $pos = $matchPos + $needleLengthChars;
        }
    }

    /**
     * Determine if a file appears to be binary by checking for null bytes.
     */
    private function isBinary(string $path): bool
    {
        $handle = @fopen($path, 'r');
        if (!$handle) {
            return true;
        }

        $chunk = fread($handle, 512);
        fclose($handle);

        return $chunk === false || strpos($chunk, "\0") !== false;
    }

    /**
     * Build a short snippet around the occurrence.
     */
    private function buildSnippet(string $line, string $needle, int $position): string
    {
        $line = rtrim($line, "\r\n");
        $start = max(0, $position - 40);
        $length = 200;

        $snippet = mb_substr($line, $start, $length, 'UTF-8');

        if ($start > 0) {
            $snippet = '…' . $snippet;
        }

        if ($start + $length < mb_strlen($line, 'UTF-8')) {
            $snippet .= '…';
        }

        return $snippet;
    }
}
