<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render the String Replacer admin page.
 */
function string_replacer_render_admin_page(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'string-replacer'));
    }

    $active_tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'search';
    $state = string_replacer_handle_request($active_tab);
    $search = $state['search'] ?? '';
    $replace = $state['replace'] ?? '';
    $mode = $state['mode'] ?? 'replace_all';
    $include_uploads = false;
    $results = $state['results'] ?? [];
    $errors = $state['errors'] ?? [];
    $searched = $state['searched'] ?? false;
    $summary = $state['replace_summary'] ?? null;
    $logs = $state['logs'] ?? [];
?>
    <div class="wrap">
        <h1><?php esc_html_e('String Replacer', 'string-replacer'); ?></h1>
        <p><?php esc_html_e('Search and replace across WordPress files with backups and logging.', 'string-replacer'); ?></p>

        <h2 class="nav-tab-wrapper">
            <a href="<?php echo esc_url(add_query_arg('tab', 'search')); ?>" class="nav-tab <?php echo $active_tab === 'search' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Search & Replace', 'string-replacer'); ?></a>
            <a href="<?php echo esc_url(add_query_arg('tab', 'logs')); ?>" class="nav-tab <?php echo $active_tab === 'logs' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Logs', 'string-replacer'); ?></a>
        </h2>

        <?php if (!empty($errors)) : ?>
            <div class="notice notice-error">
                <ul>
                    <?php foreach ($errors as $error) : ?>
                        <li><?php echo esc_html($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!empty($summary) && $active_tab === 'search') : ?>
            <div class="notice notice-success string-replacer-notice">
                <p>
                    <?php
                    printf(
                        /* translators: 1: number of files, 2: number of replacements */
                        esc_html__('Replaced in %1$d file(s), %2$d occurrence(s).', 'string-replacer'),
                        (int) ($summary['files'] ?? 0),
                        (int) ($summary['replacements'] ?? 0)
                    );
                    ?>
                    <?php if (!empty($summary['backup_dir'])) : ?>
                        <br><?php printf(esc_html__('Backups stored in: %s', 'string-replacer'), esc_html($summary['backup_dir'])); ?>
                    <?php endif; ?>
                </p>
                <?php if (!empty($summary['errors'])) : ?>
                    <ul>
                        <?php foreach ($summary['errors'] as $error) : ?>
                            <li><?php echo esc_html($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($active_tab === 'search') : ?>
            <form method="post" class="string-replacer-form">
                <?php wp_nonce_field('string_replacer_search', 'string_replacer_nonce'); ?>
                <input type="hidden" name="string_replacer_tab" value="search" />
                <table class="form-table" role="presentation">
                    <tbody>
                        <tr>
                            <th scope="row"><label for="string-replacer-search"><?php esc_html_e('Search for', 'string-replacer'); ?></label></th>
                            <td>
                                <input type="text" class="regular-text" id="string-replacer-search" name="string_replacer_search" value="<?php echo esc_attr($search); ?>" required />
                                <p class="description"><?php esc_html_e('String to find in files.', 'string-replacer'); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e('Scan scope', 'string-replacer'); ?></th>
                            <td>
                                <p class="description"><?php esc_html_e('Scans all files under the WordPress root (public_html) except the uploads directory.', 'string-replacer'); ?></p>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p class="submit">
                    <input type="hidden" name="string_replacer_action" value="search" />
                    <button type="submit" class="button button-primary"><?php esc_html_e('Search', 'string-replacer'); ?></button>
                </p>
            </form>

            <?php if ($searched) : ?>
                <h2><?php esc_html_e('Search Results', 'string-replacer'); ?></h2>
                <?php if (empty($results)) : ?>
                    <p><?php esc_html_e('No matches found.', 'string-replacer'); ?></p>
                <?php else : ?>
                    <form method="post" class="string-replacer-form">
                        <input type="hidden" name="string_replacer_search" value="<?php echo esc_attr($search); ?>" />
                        <input type="hidden" name="string_replacer_tab" value="search" />
                        <?php wp_nonce_field('string_replacer_search', 'string_replacer_nonce'); ?>

                        <table class="form-table" role="presentation">
                            <tbody>
                                <tr>
                                    <th scope="row"><label for="string-replacer-replace"><?php esc_html_e('Replace with', 'string-replacer'); ?></label></th>
                                    <td>
                                        <input type="text" class="regular-text" id="string-replacer-replace" name="string_replacer_replace" value="<?php echo esc_attr($replace); ?>" required />
                                        <p class="description"><?php esc_html_e('Enter the replacement text, then choose selective or bulk replace.', 'string-replacer'); ?></p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th class="check-column"><input type="checkbox" id="string-replacer-select-all" /></th>
                                    <th><?php esc_html_e('File', 'string-replacer'); ?></th>
                                    <th><?php esc_html_e('Line', 'string-replacer'); ?></th>
                                    <th><?php esc_html_e('Snippet', 'string-replacer'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($results as $index => $result) : ?>
                                    <tr>
                                        <th class="check-column">
                                            <input type="checkbox" name="string_replacer_selected[]" value="<?php echo esc_attr($index); ?>" />
                                        </th>
                                        <td><?php echo esc_html($result['path']); ?></td>
                                        <td><?php echo esc_html((string) $result['line']); ?></td>
                                        <td class="string-replacer-snippet"><code><?php echo esc_html($result['snippet']); ?></code></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <p class="description"><?php esc_html_e('Select specific occurrences for selective replace, or use bulk replace for all occurrences.', 'string-replacer'); ?></p>
                        <p class="submit">
                            <button type="submit" name="string_replacer_action" value="replace_selected" class="button"><?php esc_html_e('Replace Selected', 'string-replacer'); ?></button>
                            <button type="submit" name="string_replacer_action" value="replace_all" class="button button-primary"><?php esc_html_e('Replace All (Bulk)', 'string-replacer'); ?></button>
                        </p>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        <?php else : ?>
            <form method="post" class="string-replacer-form string-replacer-logs-form">
                <?php wp_nonce_field('string_replacer_logs', 'string_replacer_logs_nonce'); ?>
                <input type="hidden" name="string_replacer_tab" value="logs" />
                <p class="submit">
                    <button type="submit" name="string_replacer_action" value="export_logs" class="button"><?php esc_html_e('Export Logs (CSV)', 'string-replacer'); ?></button>
                </p>
            </form>

            <h2><?php esc_html_e('Recent Logs', 'string-replacer'); ?></h2>
            <?php if (empty($logs)) : ?>
                <p><?php esc_html_e('No log entries found yet.', 'string-replacer'); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Date/Time', 'string-replacer'); ?></th>
                            <th><?php esc_html_e('File', 'string-replacer'); ?></th>
                            <th><?php esc_html_e('Count', 'string-replacer'); ?></th>
                            <th><?php esc_html_e('From', 'string-replacer'); ?></th>
                            <th><?php esc_html_e('To', 'string-replacer'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $entry) : ?>
                            <tr>
                                <td><?php echo esc_html($entry['time']); ?></td>
                                <td><?php echo esc_html($entry['file']); ?></td>
                                <td><?php echo esc_html((string) $entry['count']); ?></td>
                                <td><code><?php echo esc_html($entry['old']); ?></code></td>
                                <td><code><?php echo esc_html($entry['new']); ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php
}

/**
 * Handle form submission and return state.
 *
 * @return array<string, mixed>
 */
function string_replacer_handle_request(string $active_tab = 'search'): array
{
    $state = [
        'search' => '',
        'replace' => '',
        'mode' => 'replace_all',
        'results' => [],
        'errors' => [],
        'searched' => false,
        'replace_summary' => null,
        'action' => 'search',
        'logs' => [],
    ];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        if ($active_tab === 'logs') {
            $state['logs'] = string_replacer_read_logs();
        }
        return $state;
    }

    $tab_from_post = isset($_POST['string_replacer_tab']) ? sanitize_key(wp_unslash($_POST['string_replacer_tab'])) : 'search';
    if ($tab_from_post !== $active_tab) {
        $active_tab = $tab_from_post;
    }

    if ($active_tab === 'logs') {
        if (!isset($_POST['string_replacer_logs_nonce']) || !wp_verify_nonce(wp_unslash($_POST['string_replacer_logs_nonce']), 'string_replacer_logs')) {
            $state['errors'][] = __('Security check failed. Please try again.', 'string-replacer');
            return $state;
        }

        $action = isset($_POST['string_replacer_action']) ? sanitize_text_field(wp_unslash($_POST['string_replacer_action'])) : '';
        $entries = string_replacer_read_logs();
        $state['logs'] = $entries;

        if ($action === 'export_logs' && !headers_sent()) {
            string_replacer_export_logs_csv($entries);
        }

        return $state;
    }

    if (!isset($_POST['string_replacer_nonce']) || !wp_verify_nonce(wp_unslash($_POST['string_replacer_nonce']), 'string_replacer_search')) {
        $state['errors'][] = __('Security check failed. Please try again.', 'string-replacer');
        return $state;
    }

    $state['action'] = isset($_POST['string_replacer_action']) ? sanitize_text_field(wp_unslash($_POST['string_replacer_action'])) : 'search';
    $state['search'] = isset($_POST['string_replacer_search']) ? sanitize_text_field(wp_unslash($_POST['string_replacer_search'])) : '';
    $state['replace'] = isset($_POST['string_replacer_replace']) ? sanitize_text_field(wp_unslash($_POST['string_replacer_replace'])) : '';
    $mode_from_post = isset($_POST['string_replacer_mode']) ? sanitize_text_field(wp_unslash($_POST['string_replacer_mode'])) : null;
    if ($mode_from_post === 'selective') {
        $state['mode'] = 'selective';
    } elseif ($mode_from_post === 'replace_all') {
        $state['mode'] = 'replace_all';
    } else {
        $state['mode'] = $state['action'] === 'replace_selected' ? 'selective' : 'replace_all';
    }

    if ($state['search'] === '') {
        $state['errors'][] = __('Please enter a search string.', 'string-replacer');
        return $state;
    }

    $directories = [
        ABSPATH,
    ];

    $scanner = new FileScanner();
    $state['results'] = $scanner->search($state['search'], $directories);
    $state['searched'] = true;

    if (in_array($state['action'], ['replace_all', 'replace_selected'], true)) {
        $occurrences = $state['results'];

        if ($state['replace'] === '') {
            $state['errors'][] = __('Please enter a replacement string.', 'string-replacer');
            return $state;
        }

        if ($state['action'] === 'replace_selected') {
            $selected = isset($_POST['string_replacer_selected']) && is_array($_POST['string_replacer_selected']) ? $_POST['string_replacer_selected'] : [];
            $selectedIndexes = array_map('intval', array_map('wp_unslash', $selected));
            $occurrences = [];
            foreach ($selectedIndexes as $index) {
                if (isset($state['results'][$index])) {
                    $occurrences[] = $state['results'][$index];
                }
            }

            if (empty($occurrences)) {
                $state['errors'][] = __('No occurrences selected for replacement.', 'string-replacer');
                return $state;
            }
        }

        $logger = new Logger(STRING_REPLACER_LOG_FILE);
        $replacer = new FileReplacer($logger, STRING_REPLACER_BACKUP_DIR);
        $state['replace_summary'] = $replacer->replace($state['search'], $state['replace'], $occurrences);
    }

    return $state;
}

/**
 * Read log entries from the log file.
 *
 * @return array<int, array{time:string,file:string,count:int,old:string,new:string}>
 */
function string_replacer_read_logs(): array
{
    if (!file_exists(STRING_REPLACER_LOG_FILE)) {
        return [];
    }

    $lines = file(STRING_REPLACER_LOG_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return [];
    }

    $entries = [];
    foreach ($lines as $line) {
        $parsed = string_replacer_parse_log_line($line);
        if ($parsed) {
            $entries[] = $parsed;
        }
    }

    return array_reverse($entries); // newest first
}

/**
 * Parse a single log line.
 *
 * @param string $line
 * @return array{time:string,file:string,count:int,old:string,new:string}|null
 */
function string_replacer_parse_log_line(string $line): ?array
{
    // Expected format: [2024-01-01 00:00:00] /path | replacements: 2 | from: "old" -> "new"
    $pattern = '/^\[(.*?)\]\s+(.*?)\s+\|\s+replacements:\s+(\d+)\s+\|\s+from:\s+"(.*)"\s+->\s+"(.*)"$/';
    if (preg_match($pattern, $line, $matches) !== 1) {
        return null;
    }

    return [
        'time' => $matches[1],
        'file' => $matches[2],
        'count' => (int) $matches[3],
        'old' => $matches[4],
        'new' => $matches[5],
    ];
}

/**
 * Stream logs as CSV and exit.
 *
 * @param array<int, array{time:string,file:string,count:int,old:string,new:string}> $entries
 */
function string_replacer_export_logs_csv(array $entries): void
{
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=string-replacer-logs.csv');

    $output = fopen('php://output', 'w');
    if ($output === false) {
        exit;
    }

    fputcsv($output, ['time', 'file', 'count', 'old', 'new']);
    foreach ($entries as $row) {
        fputcsv($output, [
            $row['time'],
            $row['file'],
            $row['count'],
            $row['old'],
            $row['new'],
        ]);
    }

    fclose($output);
    exit;
}
