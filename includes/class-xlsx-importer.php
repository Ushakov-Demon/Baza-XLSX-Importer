<?php

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class Baza_Xlsx_Importer {

    private string $page_hook = '';

    private static function post_fields(): array {
        return [
            'post_title'   => __('Title',      'baza-xlsx-importer'),
            'post_content' => __('Content',    'baza-xlsx-importer'),
            'post_excerpt' => __('Excerpt',    'baza-xlsx-importer'),
            'post_name'    => __('Slug',       'baza-xlsx-importer'),
            'post_status'  => __('Status',     'baza-xlsx-importer'),
            'post_date'    => __('Date',       'baza-xlsx-importer'),
            'post_author'  => __('Author ID',  'baza-xlsx-importer'),
            'menu_order'   => __('Menu Order', 'baza-xlsx-importer'),
        ];
    }

    private static function post_statuses(): array {
        return [
            'publish' => __('Published',     'baza-xlsx-importer'),
            'draft'   => __('Draft',         'baza-xlsx-importer'),
            'pending' => __('Pending Review','baza-xlsx-importer'),
            'private' => __('Private',       'baza-xlsx-importer'),
            'future'  => __('Scheduled',     'baza-xlsx-importer'),
        ];
    }

    public function __construct() {
        add_action('init',                  [$this, 'load_textdomain']);
        add_action('admin_menu',            [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_init',            [$this, 'handle_clear_tmp']);
    }

    /* =====================================================
       Textdomain
    ===================================================== */

    public function load_textdomain(): void {
        load_plugin_textdomain(
            'baza-xlsx-importer',
            false,
            dirname(plugin_basename(XLSX_IMPORTER_DIR . '/xlsx-importer.php')) . '/languages'
        );
    }

    /* =====================================================
       Menu
    ===================================================== */

    public function register_menu(): void {
        $this->page_hook = add_menu_page(
            __('Baza XLSX Import', 'baza-xlsx-importer'),
            __('Baza XLSX Import', 'baza-xlsx-importer'),
            'manage_options',
            'simple-xlsx-importer',
            [$this, 'render_page'],
            'dashicons-upload'
        );
    }

    public function enqueue_assets(string $hook): void {
        if ($hook !== $this->page_hook) {
            return;
        }
        wp_enqueue_style(
            'xlsx-importer-admin',
            XLSX_IMPORTER_URL . 'assets/css/admin.css',
            [],
            XLSX_IMPORTER_VERSION
        );
        wp_enqueue_script(
            'xlsx-importer-admin',
            XLSX_IMPORTER_URL . 'assets/js/admin.js',
            [],
            XLSX_IMPORTER_VERSION,
            true
        );
        wp_localize_script('xlsx-importer-admin', 'xlsxI18n', [
            'noFileSelected' => __('No file selected', 'baza-xlsx-importer'),
            'kb'             => __('KB', 'baza-xlsx-importer'),
        ]);
    }

    /* =====================================================
       Admin Page
    ===================================================== */

    public function handle_clear_tmp(): void {
        if (empty($_GET['xlsx_clear_tmp']) || ($_GET['page'] ?? '') !== 'simple-xlsx-importer') {
            return;
        }
        check_admin_referer('xlsx_clear_tmp');
        $this->clear_cached_file();
        wp_safe_redirect(admin_url('admin.php?page=simple-xlsx-importer'));
        exit;
    }

    public function render_page(): void {
        if (!empty($_FILES['xlsx_file']['tmp_name']) && $_FILES['xlsx_file']['error'] === UPLOAD_ERR_OK) {
            $original = sanitize_file_name($_FILES['xlsx_file']['name'] ?? 'upload');
            $this->store_cached_file($_FILES['xlsx_file']['tmp_name'], $original);
        }

        if (!empty($_POST['xlsx_import_submit'])) {
            $this->handle_import();
        }

        // All post types except purely internal WP ones
        $internal_types = [
            'revision', 'nav_menu_item', 'custom_css', 'customize_changeset',
            'oembed_cache', 'user_request', 'wp_block', 'wp_template',
            'wp_template_part', 'wp_global_styles', 'wp_navigation',
            'wp_font_family', 'wp_font_face',
        ];
        $post_types = array_filter(
            get_post_types([], 'objects'),
            fn($pt) => !in_array($pt->name, $internal_types, true)
        );

        $import_mode   = sanitize_text_field($_POST['import_mode'] ?? 'post');
        $current_type  = sanitize_text_field($_POST['post_type'] ?? '');
        $meta_keys     = ($import_mode === 'post' && $current_type) ? $this->get_meta_keys($current_type) : [];
        $post_fields   = self::post_fields();
        $post_statuses = self::post_statuses();
        $cached_file   = $this->get_cached_file();

        $db_tables      = $this->get_db_tables();
        $current_table  = sanitize_text_field($_POST['db_table'] ?? '');
        $table_columns  = ($import_mode === 'table' && $current_table) ? $this->get_table_columns($current_table) : [];

        include XLSX_IMPORTER_DIR . '/views/admin-page.php';
    }

    /* =====================================================
       Import Handler
    ===================================================== */

    private function handle_import(): void {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (!isset($_POST['xlsx_importer_nonce']) ||
            !wp_verify_nonce($_POST['xlsx_importer_nonce'], 'xlsx_importer_action')) {
            return;
        }

        $submit  = $_POST['xlsx_import_submit'] ?? '1';
        $is_test = ($submit === 'test');

        /* ── Resolve file ── */
        $file = '';

        if (!empty($_FILES['xlsx_file']['tmp_name']) && $_FILES['xlsx_file']['error'] === UPLOAD_ERR_OK) {
            $original = sanitize_file_name($_FILES['xlsx_file']['name'] ?? 'upload');
            $this->store_cached_file($_FILES['xlsx_file']['tmp_name'], $original);
        }

        $cached = $this->get_cached_file();
        if ($cached) {
            $file = $cached['path'];
        }

        if (empty($file)) {
            $this->log('Error: no file (upload error=' . ($_FILES['xlsx_file']['error'] ?? 'n/a') . ')');
            echo '<div class="error"><p>' . esc_html__('No file uploaded and no cached file found.', 'baza-xlsx-importer') . '</p></div>';
            return;
        }

        $import_mode    = sanitize_text_field($_POST['import_mode'] ?? 'post');
        $format         = sanitize_text_field($_POST['file_format'] ?? 'auto');
        $post_type      = sanitize_text_field($_POST['post_type'] ?? '');
        $template       = trim(sanitize_text_field($_POST['title_template'] ?? ''));
        $default_status = sanitize_key($_POST['post_status'] ?? 'publish');
        $mapping        = $_POST['mapping'] ?? [];
        $unique         = $_POST['unique'] ?? [];
        $offset         = max(0, intval($_POST['import_offset'] ?? 0));
        $limit          = max(0, intval($_POST['import_limit'] ?? 0));
        $chunk          = max(0, intval($_POST['import_chunk'] ?? 0));

        if (!array_key_exists($default_status, self::post_statuses())) {
            $default_status = 'publish';
        }

        $this->log(
            '--- Import started: mode=' . ($is_test ? 'TEST' : 'full') .
            ' import_mode=' . $import_mode . ' format=' . $format .
            ($import_mode === 'table' ? ' table=' . sanitize_text_field($_POST['db_table'] ?? '') : ' post_type=' . $post_type) .
            ' ---'
        );

        try {
            $data = $format === 'csv'
                ? $this->parse_csv($file)
                : $this->parse_xlsx($file, $format);

            if (empty($data)) {
                throw new Exception(__('File is empty', 'baza-xlsx-importer'));
            }

        } catch (Exception $e) {
            $this->log('Error: ' . $e->getMessage());
            echo '<div class="error"><p>' . esc_html($e->getMessage()) . '</p></div>';
            return;
        }

        if (count($data) < 2) {
            $this->log('Error: file is empty or has no data rows');
            return;
        }

        $headers = array_map('trim', array_shift($data));

        if ($is_test) {
            $data = array_slice($data, 0, 1);
        } elseif ($chunk > 0) {
            if ($offset > 0) {
                $data = array_slice($data, $offset);
            }
            $data = array_slice($data, 0, $chunk);
        } elseif ($limit > 0) {
            if ($offset > 0) {
                $data = array_slice($data, $offset);
            }
            $data = array_slice($data, 0, $limit);
        } elseif ($offset > 0) {
            $data = array_slice($data, $offset);
        }

        $total    = count($data);
        $imported = 0;
        $updated  = 0;

        if ($import_mode === 'table') {
            // ── Custom DB table import ─────────────────────────────────────────
            global $wpdb;

            $table = sanitize_text_field($_POST['db_table'] ?? '');
            $known = $this->get_db_tables();

            if (!in_array($table, $known, true)) {
                echo '<div class="error"><p>' . esc_html__('Invalid table selected.', 'baza-xlsx-importer') . '</p></div>';
                return;
            }

            $unique_xlsx_col = sanitize_text_field($unique['column'] ?? '');
            $unique_db_col   = sanitize_text_field($unique['meta']   ?? '');

            foreach ($data as $row) {
                if (count($row) !== count($headers)) continue;

                $item = array_combine(
                    $headers,
                    array_map(fn($v) => is_string($v) ? trim($v) : $v, $row)
                );

                $db_row = [];
                foreach ($mapping as $map) {
                    if (empty($map['column']) || empty($map['meta'])) continue;
                    $col   = $map['column'];
                    $field = $map['meta'];
                    $type  = $map['type'] ?? 'text';
                    if (!isset($item[$col])) continue;
                    $db_row[$field] = $this->cast($item[$col], $type);
                }

                if (empty($db_row)) continue;

                // Deduplication by a DB column
                $existing_id = 0;
                if ($unique_xlsx_col && $unique_db_col && isset($item[$unique_xlsx_col])) {
                    $existing_id = (int) $wpdb->get_var($wpdb->prepare(
                        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                        "SELECT id FROM `{$table}` WHERE `{$unique_db_col}` = %s LIMIT 1",
                        $item[$unique_xlsx_col]
                    ));
                }

                if ($existing_id) {
                    $wpdb->update($table, $db_row, ['id' => $existing_id]);
                    $updated++;
                } else {
                    $wpdb->insert($table, $db_row);
                    $imported++;
                }
            }
        } else {
            // ── WordPress post type import ─────────────────────────────────────
            foreach ($data as $row) {
                if (count($row) !== count($headers)) {
                    continue;
                }

                $item = array_combine(
                    $headers,
                    array_map(fn($v) => is_string($v) ? trim($v) : $v, $row)
                );

                $title = $template;
                foreach ($item as $k => $v) {
                    $title = str_replace('{' . $k . '}', $this->cast($v, 'text'), $title);
                }

                $post_id = $this->find_duplicate($post_type, $unique, $item);

                if ($post_id) {
                    wp_update_post(['ID' => $post_id, 'post_title' => $title]);
                    $updated++;
                } else {
                    $post_id = wp_insert_post([
                        'post_title'  => $title,
                        'post_status' => $default_status,
                        'post_type'   => $post_type,
                    ]);

                    if (is_wp_error($post_id)) {
                        $this->log($post_id->get_error_message());
                        continue;
                    }

                    $imported++;
                }

                $this->save_fields($post_id, $mapping, $item);
            }
        }

        $next_offset = $offset + $total;
        $this->log("Done: imported=$imported updated=$updated rows=$total offset=$offset");

        $mode_badge = $is_test
            ? ' &nbsp;<strong style="color:#c00">[' . esc_html__('TEST — 1 row', 'baza-xlsx-importer') . ']</strong>'
            : '';

        echo '<div class="updated notice"><p>';
        echo esc_html__('Imported', 'baza-xlsx-importer') . ': ' . $imported
           . '&emsp;' . esc_html__('Updated', 'baza-xlsx-importer') . ': ' . $updated
           . $mode_badge . '<br>';
        echo esc_html__('Rows processed', 'baza-xlsx-importer') . ': ' . $total
           . ' (offset ' . $offset . ' – ' . ($next_offset - 1) . ')';
        if (!$is_test && $chunk > 0) {
            echo '<br>' . esc_html__('Next offset', 'baza-xlsx-importer') . ': <strong>' . $next_offset . '</strong>';
        }
        echo '</p></div>';
    }

    /* =====================================================
       Temp file cache
    ===================================================== */

    private function tmp_dir(): string {
        return WP_CONTENT_DIR . '/uploads/xlsx-importer-tmp/';
    }

    private static function allowed_mime_types(): array {
        return [
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls'  => 'application/vnd.ms-excel',
            'csv'  => 'text/csv',
        ];
    }

    private function store_cached_file(string $source, string $original_name): void {
        $check = wp_check_filetype_and_ext($source, $original_name, self::allowed_mime_types());

        if (empty($check['ext'])) {
            $this->log('Upload rejected: invalid file type for ' . $original_name);
            return;
        }

        $dir = $this->tmp_dir();

        if (!file_exists($dir)) {
            wp_mkdir_p($dir);
            file_put_contents($dir . 'index.php', '<?php // silence');
            file_put_contents($dir . '.htaccess', 'Deny from all');
        }

        $uid = get_current_user_id();
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        $old = get_transient('xlsx_tmp_' . $uid);
        if ($old && file_exists($old['path'])) {
            unlink($old['path']);
        }

        $dest = $dir . 'xlsx-' . $uid . '-' . time() . '.' . $ext;

        if (copy($source, $dest)) {
            set_transient('xlsx_tmp_' . $uid, [
                'path' => $dest,
                'name' => $original_name,
                'size' => filesize($dest),
            ], 3 * HOUR_IN_SECONDS);
        }
    }

    private function get_cached_file(): ?array {
        $uid  = get_current_user_id();
        $info = get_transient('xlsx_tmp_' . $uid);

        if ($info && file_exists($info['path'])) {
            return $info;
        }

        return null;
    }

    private function clear_cached_file(): void {
        $uid  = get_current_user_id();
        $info = get_transient('xlsx_tmp_' . $uid);

        if ($info && file_exists($info['path'])) {
            unlink($info['path']);
        }

        delete_transient('xlsx_tmp_' . $uid);
    }

    /* =====================================================
       Parsing
    ===================================================== */

    private function parse_csv(string $file): array {
        $content = file_get_contents($file);

        if ($content === false) {
            throw new Exception(__('Cannot read CSV file', 'baza-xlsx-importer'));
        }

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $firstLine = strtok($content, "\n");
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $content));
        $data  = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $data[] = array_map('trim', str_getcsv($line, $delimiter));
        }

        return $data;
    }

    private function parse_xlsx(string $file, string $format): array {
        if (!class_exists('ZipArchive')) {
            throw new Exception(__('ZIP extension not enabled', 'baza-xlsx-importer'));
        }

        $reader = $format === 'xlsx'
            ? IOFactory::createReader('Xlsx')
            : IOFactory::createReaderForFile($file);

        $data = [];
        foreach ($reader->load($file)->getActiveSheet()->toArray() as $row) {
            $data[] = array_map(fn($v) => is_string($v) ? trim($v) : $v, $row);
        }

        return $data;
    }

    /* =====================================================
       Duplicate Detection
    ===================================================== */

    private function find_duplicate(string $post_type, array $unique, array $item): int {
        if (empty($unique['column']) || empty($unique['meta']) || empty($item[$unique['column']])) {
            return 0;
        }

        $found = get_posts([
            'post_type'      => $post_type,
            'meta_key'       => $unique['meta'],
            'meta_value'     => $item[$unique['column']],
            'fields'         => 'ids',
            'posts_per_page' => 1,
        ]);

        return $found ? (int) $found[0] : 0;
    }

    /* =====================================================
       Save fields: splits mapping into post fields vs meta
    ===================================================== */

    private function save_fields(int $post_id, array $mapping, array $item): void {
        $post_data = ['ID' => $post_id];

        foreach ($mapping as $map) {
            if (empty($map['column']) || empty($map['meta'])) {
                continue;
            }

            $col   = $map['column'];
            $field = $map['meta'];
            $type  = $map['type'] ?? 'text';

            if (!isset($item[$col])) {
                $this->log(sprintf(
                    'Column not found: [%s] (hex: %s) | Available: %s',
                    $col,
                    bin2hex($col),
                    implode(', ', array_map(fn($k) => "[{$k}](" . bin2hex($k) . ")", array_keys($item)))
                ));
                continue;
            }

            $value = $this->cast($item[$col], $type);

            if (array_key_exists($field, self::post_fields())) {
                if ($field === 'post_date' || $field === 'post_date_gmt') {
                    $value = $this->to_mysql_date($item[$col]);
                }
                $post_data[$field] = $value;
            } else {
                update_post_meta($post_id, $field, $value);
            }
        }

        if (count($post_data) > 1) {
            wp_update_post($post_data);
        }
    }

    /* =====================================================
       Cast / Normalize Values
    ===================================================== */

    private function cast(mixed $value, string $type): mixed {
        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === null || $value === '') {
            return '';
        }

        switch ($type) {
            case 'int':
                return intval($value);
            case 'float':
                return floatval($value);
            case 'date':
                try {
                    if (is_numeric($value)) {
                        $dt = Date::excelToDateTimeObject($value);
                    } else {
                        $dt = false;
                        foreach (['!d.m.Y', '!Y-m-d', '!d/m/Y', '!m/d/Y', '!d-m-Y', '!Y/m/d'] as $fmt) {
                            $dt = DateTime::createFromFormat($fmt, $value);
                            if ($dt !== false) break;
                        }
                        if ($dt === false) {
                            $dt = new DateTime($value);
                        }
                    }
                    return $dt->format(get_option('date_format'));
                } catch (Exception $e) {
                    return '';
                }
            default:
                return sanitize_text_field($value);
        }
    }

    private function to_mysql_date(mixed $value): string {
        try {
            if (is_numeric($value)) {
                $dt = Date::excelToDateTimeObject($value);
            } else {
                $dt = false;
                foreach (['!d.m.Y', '!Y-m-d H:i:s', '!Y-m-d', '!d/m/Y', '!m/d/Y'] as $fmt) {
                    $dt = DateTime::createFromFormat($fmt, trim((string) $value));
                    if ($dt !== false) break;
                }
                if ($dt === false) {
                    $dt = new DateTime((string) $value);
                }
            }
            return $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return '';
        }
    }

    /* =====================================================
       DB Helpers
    ===================================================== */

    private function get_db_tables(): array {
        global $wpdb;
        return $wpdb->get_col('SHOW TABLES');
    }

    private function get_table_columns(string $table): array {
        global $wpdb;
        if (!in_array($table, $this->get_db_tables(), true)) {
            return [];
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results("DESCRIBE `{$table}`");
        return array_column($rows, 'Field');
    }

    private function get_meta_keys(string $post_type): array {
        global $wpdb;

        return $wpdb->get_col($wpdb->prepare("
            SELECT DISTINCT pm.meta_key
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE p.post_type = %s
            ORDER BY pm.meta_key
            LIMIT 500
        ", $post_type));
    }

    /* =====================================================
       Logger
    ===================================================== */

    private function log(string $message): void {
        file_put_contents(
            $this->tmp_dir() . 'import.log',
            '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL,
            FILE_APPEND
        );
    }
}
