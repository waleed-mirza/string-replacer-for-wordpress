<?php
if (!defined('ABSPATH')) {
    exit;
}

class Logger
{
    private string $logFile;

    public function __construct(string $logFile)
    {
        $this->logFile = $logFile;
        $this->ensureLogDirectory();
    }

    /**
     * Write a log entry.
     *
     * @param string $filePath
     * @param int    $count
     * @param string $old
     * @param string $new
     */
    public function log(string $filePath, int $count, string $old, string $new): void
    {
        $timestamp = current_time('mysql');
        $safeOld = $this->cleanValue($old);
        $safeNew = $this->cleanValue($new);
        $entry = sprintf(
            "[%s] %s | replacements: %d | from: \"%s\" -> \"%s\"%s",
            $timestamp,
            $filePath,
            $count,
            $safeOld,
            $safeNew,
            PHP_EOL
        );

        @file_put_contents($this->logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    private function ensureLogDirectory(): void
    {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }
    }

    private function cleanValue(string $value): string
    {
        return str_replace(["\r", "\n"], ' ', $value);
    }
}
