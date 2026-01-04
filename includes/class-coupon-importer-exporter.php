<?php
/**
 * Coupon Importer Exporter Class
 *
 * Handles the import and export of coupon posts via CSV files.
 * Supports ACF custom fields, multiple taxonomies (store-cat and category),
 * flexible date formats, and automatic term creation.
 *
 * @package Coupon_Import_Export
 * @version 1.0.0
 * @author  Furqan
 */

if (!defined('ABSPATH')) {
    exit;
}

class Coupon_Importer_Exporter
{
    /**
     * Initialize the plugin by registering hooks
     *
     * @return void
     */
    public function init()
    {
        add_action('admin_menu', [$this, 'register_admin_menu']);
        add_action('admin_init', [$this, 'handle_actions']);
    }

    /**
     * Register the admin menu page
     *
     * Creates a top-level menu item "Coupon IO" in the WordPress admin
     * with database import icon at position 58.
     *
     * @return void
     */
    public function register_admin_menu()
    {
        add_menu_page(
            'Coupon Import/Export',
            'Coupon IO',
            'manage_options',
            'coupon-import-export',
            [$this, 'render_admin_page'],
            'dashicons-database-import',
            58
        );
    }

    /**
     * Handle admin form actions
     *
     * Processes the export action when the export form is submitted.
     * Checks user permissions before executing.
     *
     * @return void
     */
    public function handle_actions()
    {
        if (isset($_POST['cie_action']) && $_POST['cie_action'] === 'export_csv') {
            if (!current_user_can('manage_options')) {
                return;
            }
            $this->handle_export();
        }
    }

    /**
     * Render the admin page
     *
     * Displays the import/export interface and handles import form submission.
     * Checks user permissions before rendering.
     *
     * @return void
     */
    public function render_admin_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $import_message = '';
        if (isset($_POST['cie_action']) && $_POST['cie_action'] === 'import_csv') {
            $import_message = $this->handle_import();
        }

        include CIE_PLUGIN_DIR . 'includes/admin-page.php';
    }

    /**
     * Handle CSV export
     *
     * Exports coupons to a CSV file with selected columns and optional store filtering.
     * Supports all coupon fields including ACF custom fields and taxonomies.
     *
     * Export includes:
     * - Post data (ID, title, description, status)
     * - Store taxonomy (store-cat)
     * - Category taxonomy (category)
     * - ACF custom fields (coupon_type, coupon_code, dates, etc.)
     *
     * @return void Outputs CSV file and exits
     */
    private function handle_export()
    {
        check_admin_referer('cie_export_nonce', 'cie_nonce');

        $filename = 'coupons-export-' . date('Y-m-d-H-i-s') . '.csv';

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($filename) . '"');

        $output = fopen('php://output', 'w');

        $available_columns = [
            'id' => 'id',
            'title' => 'title',
            'description' => 'description',
            'store' => 'store',
            'categories' => 'categories',
            'coupon_type' => 'coupon_type',
            'coupon_code' => 'coupon_code',
            'text_line_1' => 'text_line_1',
            'text_line_2' => 'text_line_2',
            'affiliate_link' => 'affiliate_link',
            'terms' => 'terms',
            'start_date' => 'start_date',
            'expiration_date' => 'expiration_date',
            'is_featured' => 'is_featured',
            'status' => 'status'
        ];

        $selected_keys = [];
        if (!empty($_POST['cie_export_columns']) && is_array($_POST['cie_export_columns'])) {
            $selected_keys = array_intersect(array_keys($available_columns), $_POST['cie_export_columns']);
        }

        if (empty($selected_keys)) {
            $selected_keys = array_keys($available_columns);
        }

        fputcsv($output, $selected_keys);

        $args = [
            'post_type' => 'coupon',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ];

        if (!empty($_POST['cie_export_store'])) {
            $store_name_filter = sanitize_text_field($_POST['cie_export_store']);
            $args['tax_query'] = [
                [
                    'taxonomy' => 'store-cat',
                    'field' => 'name',
                    'terms' => $store_name_filter
                ]
            ];
        }

        $query = new WP_Query($args);

        if ($query->have_posts()) {
            foreach ($query->posts as $post) {
                $terms = get_the_terms($post->ID, 'store-cat');
                $store_name = ($terms && !is_wp_error($terms)) ? $terms[0]->name : '';

                // Get categories
                $cat_terms = get_the_terms($post->ID, 'category');
                $categories = '';
                if ($cat_terms && !is_wp_error($cat_terms)) {
                    $cat_names = array_map(function ($term) {
                        return $term->name;
                    }, $cat_terms);
                    $categories = implode(',', $cat_names);
                }

                $full_data = [
                    'id' => $post->ID,
                    'title' => $post->post_title,
                    'description' => $post->post_content,
                    'store' => $store_name,
                    'categories' => $categories,
                    'coupon_type' => get_field('coupon_type', $post->ID),
                    'coupon_code' => get_field('coupon_code', $post->ID),
                    'text_line_1' => get_field('coupon_text_line_1', $post->ID),
                    'text_line_2' => get_field('coupon_text_line_2', $post->ID),
                    'affiliate_link' => get_field('coupon_affiliate_link', $post->ID),
                    'terms' => get_field('terms_&_conditions', $post->ID),
                    'start_date' => get_field('Start_Date', $post->ID),
                    'expiration_date' => get_field('expiration_date', $post->ID),
                    'is_featured' => get_field('is_featured', $post->ID) ? '1' : '0',
                    'status' => $post->post_status
                ];

                $row = [];
                foreach ($selected_keys as $key) {
                    // Security: Prevent CSV injection
                    $value = $full_data[$key] ?? '';
                    $row[] = $this->sanitize_csv_value($value);
                }

                fputcsv($output, $row);
            }
        }

        fclose($output);
        exit;
    }

    /**
     * Prevent CSV injection by escaping dangerous characters
     *
     * Protects against formula injection when CSV is opened in Excel/Sheets.
     * If a cell value starts with =, +, -, @, tab, or carriage return,
     * it's prefixed with a single quote to prevent execution.
     *
     * @param string $value Cell value to sanitize
     * @return string Sanitized value safe for CSV export
     */
    private function sanitize_csv_value($value)
    {
        if (empty($value)) {
            return $value;
        }

        // Check if value starts with dangerous characters
        $first_char = substr($value, 0, 1);
        if (in_array($first_char, ['=', '+', '-', '@', "\t", "\r"])) {
            // Prefix with single quote to prevent formula execution
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Handle CSV import
     *
     * Imports coupons from a CSV file, creating new posts or updating existing ones.
     * Supports flexible column names via aliases and multiple date formats.
     *
     * Import behavior:
     * - If 'id' column is empty: Creates a new coupon post
     * - If 'id' column has value: Updates the existing coupon
     *
     * Taxonomy handling:
     * - Store taxonomy (store-cat): Auto-creates stores if they don't exist
     * - Category taxonomy (category): Auto-creates categories if they don't exist
     * - Supports comma-separated values for multiple terms
     *
     * Date formats supported:
     * - YYYYMMDD (e.g., 20251231)
     * - DD/MM/YYYY (e.g., 31/12/2025)
     * - YYYY-MM-DD (e.g., 2025-12-31)
     *
     * Column aliases:
     * - expiration_date: expiration, expiry, end_date
     * - start_date: start, begin_date
     * - is_featured: featured, is_feature, feature
     * - coupon_type: type
     * - coupon_code: code
     * - store: store_name
     *
     * @return string Status message with counts of created, updated, and error records
     */
    private function handle_import()
    {
        check_admin_referer('cie_import_nonce', 'cie_nonce');

        if (!isset($_FILES['cie_import_file']) || $_FILES['cie_import_file']['error']) {
            return 'Error uploading file.';
        }

        // Security: Validate file type
        $file_type = $_FILES['cie_import_file']['type'];
        $allowed_types = ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'];

        if (!in_array($file_type, $allowed_types)) {
            return 'Invalid file type. Please upload a CSV file.';
        }

        // Security: Validate file extension
        $file_name = $_FILES['cie_import_file']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_ext !== 'csv') {
            return 'Invalid file extension. Only .csv files are allowed.';
        }

        // Security: Validate file size (10MB max)
        $max_size = 10 * 1024 * 1024; // 10MB
        if ($_FILES['cie_import_file']['size'] > $max_size) {
            return 'File too large. Maximum size is 10MB.';
        }

        $file = $_FILES['cie_import_file']['tmp_name'];
        $handle = fopen($file, 'r');

        if (!$handle) {
            return 'Could not open file.';
        }

        $headers = fgetcsv($handle);
        $headers = array_map('trim', $headers);
        $headers = array_map('strtolower', $headers);
        $header_map = array_flip($headers);

        if (!isset($header_map['title'])) {
            fclose($handle);
            return "Missing required column: title";
        }

        $count_updated = 0;
        $count_created = 0;
        $count_errors = 0;

        $aliases = [
            'expiration_date' => ['expiration', 'expiry', 'end_date'],
            'start_date' => ['start', 'begin_date'],
            'is_featured' => ['featured', 'is_feature', 'feature'],
            'coupon_type' => ['type'],
            'coupon_code' => ['code'],
            'store' => ['store_name']
        ];

        while (($data = fgetcsv($handle)) !== false) {
            $val = function ($col) use ($data, $header_map, $aliases) {
                if (isset($header_map[$col])) {
                    return trim($data[$header_map[$col]]);
                }
                if (isset($aliases[$col])) {
                    foreach ($aliases[$col] as $alias) {
                        if (isset($header_map[$alias])) {
                            return trim($data[$header_map[$alias]]);
                        }
                    }
                }
                return '';
            };

            $id = $val('id');
            $title = $val('title');

            if (empty($title)) {
                $count_errors++;
                continue;
            }

            $post_data = [
                'post_title' => $title,
                'post_content' => $val('description'),
                'post_type' => 'coupon',
                'post_status' => $val('status') ?: 'publish'
            ];

            $post_id = 0;

            if (!empty($id)) {
                $post_data['ID'] = intval($id);
                $post_id = wp_update_post($post_data);
                if ($post_id) {
                    $count_updated++;
                } else {
                    $count_errors++;
                    continue;
                }
            } else {
                $post_id = wp_insert_post($post_data);
                if ($post_id) {
                    $count_created++;
                } else {
                    $count_errors++;
                    continue;
                }
            }

            if (function_exists('update_field')) {
                update_field('coupon_type', $val('coupon_type'), $post_id);
                update_field('coupon_code', $val('coupon_code'), $post_id);
                update_field('coupon_text_line_1', $val('text_line_1'), $post_id);
                update_field('coupon_text_line_2', $val('text_line_2'), $post_id);
                update_field('coupon_affiliate_link', $val('affiliate_link'), $post_id);
                update_field('terms_&_conditions', $val('terms'), $post_id);

                // Process Start Date
                $raw_start = $val('start_date');
                if (!empty($raw_start)) {
                    if (preg_match('/^\d{8}$/', $raw_start)) {
                        update_field('Start_Date', $raw_start, $post_id);
                    } else {
                        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $raw_start, $matches)) {
                            $raw_start = $matches[1] . '-' . $matches[2] . '-' . $matches[3];
                        }
                        $timestamp = strtotime($raw_start);
                        if ($timestamp && $timestamp > 0) {
                            update_field('Start_Date', date('Ymd', $timestamp), $post_id);
                        }
                    }
                } else {
                    delete_field('Start_Date', $post_id);
                }

                // Process Expiration Date
                $raw_exp = $val('expiration_date');
                if (!empty($raw_exp)) {
                    if (preg_match('/^\d{8}$/', $raw_exp)) {
                        update_field('expiration_date', $raw_exp, $post_id);
                    } else {
                        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $raw_exp, $matches)) {
                            $raw_exp = $matches[1] . '-' . $matches[2] . '-' . $matches[3];
                        }
                        $timestamp = strtotime($raw_exp);
                        if ($timestamp && $timestamp > 0) {
                            update_field('expiration_date', date('Ymd', $timestamp), $post_id);
                        }
                    }
                } else {
                    delete_field('expiration_date', $post_id);
                }

                // Featured Logic
                $is_feat = $val('is_featured');
                if ($is_feat === '1' || strtolower($is_feat) === 'yes' || strtolower($is_feat) === 'true') {
                    update_field('is_featured', '1', $post_id);
                } else {
                    update_field('is_featured', '0', $post_id);
                }
            }

            // Taxonomy: Store
            $store_input = $val('store');
            if (!empty($store_input)) {
                $store_parts = explode(',', $store_input);
                $term_ids = [];
                $store_names = [];

                foreach ($store_parts as $part) {
                    $part = trim($part);
                    if (empty($part))
                        continue;

                    $t_id = 0;
                    $t_name = '';

                    if (is_numeric($part)) {
                        $term = get_term($part, 'store-cat');
                        if ($term && !is_wp_error($term)) {
                            $t_id = $term->term_id;
                            $t_name = $term->name;
                        }
                    } else {
                        $term = term_exists($part, 'store-cat');
                        if (!$term) {
                            $term = wp_insert_term($part, 'store-cat');
                        }

                        if (!is_wp_error($term)) {
                            $t_id = is_array($term) ? $term['term_id'] : $term;
                            $t_obj = get_term($t_id, 'store-cat');
                            if ($t_obj && !is_wp_error($t_obj)) {
                                $t_name = $t_obj->name;
                            } else {
                                $t_name = $part;
                            }
                        }
                    }

                    if ($t_id) {
                        $term_ids[] = intval($t_id);
                        $store_names[] = $t_name;
                    }
                }

                if (!empty($term_ids)) {
                    wp_set_post_terms($post_id, $term_ids, 'store-cat');

                    if (!empty($store_names) && function_exists('update_field')) {
                        update_field('store', $store_names[0], $post_id);
                    }
                }
            }

            // Taxonomy: Categories
            $categories_input = $val('categories');
            if (!empty($categories_input)) {
                $category_parts = explode(',', $categories_input);
                $cat_term_ids = [];

                foreach ($category_parts as $cat_part) {
                    $cat_part = trim($cat_part);
                    if (empty($cat_part))
                        continue;

                    $cat_id = 0;

                    if (is_numeric($cat_part)) {
                        $cat_term = get_term($cat_part, 'category');
                        if ($cat_term && !is_wp_error($cat_term)) {
                            $cat_id = $cat_term->term_id;
                        }
                    } else {
                        $cat_term = term_exists($cat_part, 'category');
                        if (!$cat_term) {
                            $cat_term = wp_insert_term($cat_part, 'category');
                        }

                        if (!is_wp_error($cat_term)) {
                            $cat_id = is_array($cat_term) ? $cat_term['term_id'] : $cat_term;
                        }
                    }

                    if ($cat_id) {
                        $cat_term_ids[] = intval($cat_id);
                    }
                }

                if (!empty($cat_term_ids)) {
                    wp_set_post_terms($post_id, $cat_term_ids, 'category');
                }
            }
        }

        fclose($handle);

        return "Import complete. Created: $count_created. Updated: $count_updated. Errors: $count_errors.";
    }
}
