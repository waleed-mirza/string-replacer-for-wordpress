<?php
if (!defined('ABSPATH')) {
    exit;
}

class FileReplacer
{
    private Logger $logger;
    private string $backupBase;

    public function __construct(Logger $logger, string $backupBase)
    {
        $this->logger = $logger;
        $this->backupBase = trailingslashit($backupBase);
    }

    /**
     * Replace occurrences in the provided result set.
     *
     * @param string $needle
     * @param string $replacement
     * @param array  $occurrences
     *
     * @return array{files:int,replacements:int,backup_dir:string,errors:array<int,string>}
     */
    public function replace(string $needle, string $replacement, array $occurrences): array
    {
        $summary = [
            'files' => 0,
            'replacements' => 0,
            'backup_dir' => '',
            'errors' => [],
        ];

        if (empty($occurrences)) {
            return $summary;
        }

        $backupRoot = $this->createBackupRoot();
        $summary['backup_dir'] = $backupRoot;

        $byFile = [];
        foreach ($occurrences as $item) {
            if (empty($item['path'])) {
                continue;
            }
            $byFile[$item['path']][] = $item;
        }

        foreach ($byFile as $path => $items) {
            $fileSummary = $this->replaceInFile($path, $needle, $replacement, $items, $backupRoot);
            if ($fileSummary['error'] !== null) {
                $summary['errors'][] = $fileSummary['error'];
                continue;
            }

            if ($fileSummary['replacements'] > 0) {
                $summary['files']++;
                $summary['replacements'] += $fileSummary['replacements'];
                $this->logger->log($path, $fileSummary['replacements'], $needle, $replacement);
            }
        }

        return $summary;
    }

    /**
     * Replace occurrences within a single file.
     *
     * @param string $path
     * @param string $needle
     * @param string $replacement
     * @param array<int, array{abs_offset:int,length:int}> $items
     * @param string $backupRoot
     *
     * @return array{replacements:int,error:?string}
     */
    private function replaceInFile(string $path, string $needle, string $replacement, array $items, string $backupRoot): array
    {
        if (!file_exists($path) || !is_readable($path) || !is_writable($path)) {
            return [
                'replacements' => 0,
                'error' => sprintf(__('File not accessible: %s', 'string-replacer'), $path),
            ];
        }

        $original = file_get_contents($path);
        if ($original === false) {
            return [
                'replacements' => 0,
                'error' => sprintf(__('Failed to read file: %s', 'string-replacer'), $path),
            ];
        }

        if (!$this->backupFile($path, $backupRoot)) {
            return [
                'replacements' => 0,
                'error' => sprintf(__('Failed to backup file: %s', 'string-replacer'), $path),
            ];
        }

        $perms = fileperms($path);

        // Sort descending by absolute offset to avoid shifting positions.
        usort(
            $items,
            static function (array $a, array $b): int {
                return $b['abs_offset'] <=> $a['abs_offset'];
            }
        );

        $content = $original;
        $count = 0;
        foreach ($items as $item) {
            if (!isset($item['abs_offset'], $item['length'])) {
                continue;
            }
            $offset = (int) $item['abs_offset'];
            $length = (int) $item['length'];
            if ($offset < 0 || $length < 0) {
                continue;
            }
            $content = substr_replace($content, $replacement, $offset, $length);
            $count++;
        }

        if ($content === $original) {
            return [
                'replacements' => 0,
                'error' => null,
            ];
        }

        $written = file_put_contents($path, $content, LOCK_EX);
        if ($written === false) {
            return [
                'replacements' => 0,
                'error' => sprintf(__('Failed to write file: %s', 'string-replacer'), $path),
            ];
        }

        if ($perms !== false) {
            @chmod($path, $perms & 0777);
        }

        return [
            'replacements' => $count,
            'error' => null,
        ];
    }

    /**
     * Create a timestamped backup directory.
     */
    private function createBackupRoot(): string
    {
        $timestamp = current_time('YmdHis');
        $root = $this->backupBase . trailingslashit($timestamp);
        if (!is_dir($root)) {
            wp_mkdir_p($root);
        }
        return $root;
    }

    /**
     * Backup a file into the backup root while preserving structure.
     */
    private function backupFile(string $path, string $backupRoot): bool
    {
        $relative = ltrim(str_replace(ABSPATH, '', $path), '/\\');
        $target = $backupRoot . $relative;
        $targetDir = dirname($target);

        if (!is_dir($targetDir)) {
            wp_mkdir_p($targetDir);
        }

        if (!copy($path, $target)) {
            return false;
        }

        $perms = fileperms($path);
        if ($perms !== false) {
            @chmod($target, $perms & 0777);
        }

        return true;
    }
}
