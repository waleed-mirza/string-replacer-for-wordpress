<?php

/**
 * Plugin Name: String Replacer
 * Description: Skeleton plugin that registers the String Replacer admin page under Tools.
 * Version: 0.1.0
 * Requires at least: 6.9
 * Requires PHP: 7.4
 * Author: Waleed Akhtar
 * Text Domain: string-replacer
 */

if (!defined('ABSPATH')) {
    exit;
}

define('STRING_REPLACER_VERSION', '0.1.0');
define('STRING_REPLACER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('STRING_REPLACER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('STRING_REPLACER_BACKUP_DIR', STRING_REPLACER_PLUGIN_DIR . 'backups/');
define('STRING_REPLACER_LOG_FILE', STRING_REPLACER_PLUGIN_DIR . 'logs/replacements.log');

auto_load_string_replacer_files();
string_replacer_ensure_storage();

/**
 * Autoload required files for the plugin.
 */
function auto_load_string_replacer_files(): void
{
    $class_files = [
        STRING_REPLACER_PLUGIN_DIR . 'classes/FileScanner.php',
        STRING_REPLACER_PLUGIN_DIR . 'classes/FileReplacer.php',
        STRING_REPLACER_PLUGIN_DIR . 'classes/Logger.php',
    ];

    foreach ($class_files as $file) {
        if (file_exists($file)) {
            require_once $file;
        }
    }

    $admin_page = STRING_REPLACER_PLUGIN_DIR . 'admin/admin-page.php';
    if (file_exists($admin_page)) {
        require_once $admin_page;
    }
}

/**
 * Ensure backup and log directories exist.
 */
function string_replacer_ensure_storage(): void
{
    if (!is_dir(STRING_REPLACER_BACKUP_DIR)) {
        wp_mkdir_p(STRING_REPLACER_BACKUP_DIR);
    }

    $log_dir = dirname(STRING_REPLACER_LOG_FILE);
    if (!is_dir($log_dir)) {
        wp_mkdir_p($log_dir);
    }
}

add_action('admin_menu', 'string_replacer_register_admin_menu');
add_action('admin_enqueue_scripts', 'string_replacer_enqueue_admin_assets');

/**
 * Register the plugin's admin page under Tools.
 */
function string_replacer_register_admin_menu(): void
{
    add_management_page(
        __('String Replacer', 'string-replacer'),
        __('String Replacer', 'string-replacer'),
        'manage_options',
        'string-replacer',
        'string_replacer_render_admin_page'
    );
}

/**
 * Enqueue admin scripts and styles for the String Replacer page.
 *
 * @param string $hook Current admin page hook.
 */
function string_replacer_enqueue_admin_assets(string $hook): void
{
    if ($hook !== 'tools_page_string-replacer') {
        return;
    }

    wp_enqueue_style(
        'string-replacer-admin',
        STRING_REPLACER_PLUGIN_URL . 'admin/css/admin.css',
        [],
        STRING_REPLACER_VERSION
    );

    wp_enqueue_script(
        'string-replacer-admin',
        STRING_REPLACER_PLUGIN_URL . 'admin/js/admin.js',
        ['jquery'],
        STRING_REPLACER_VERSION,
        true
    );
}
