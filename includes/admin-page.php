<?php
/**
 * Admin Page Template
 *
 * @package Coupon_Import_Export
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <h1>Coupon Import / Export</h1>

    <?php if ($import_message): ?>
        <div class="notice notice-info is-dismissible">
            <p><?php echo esc_html($import_message); ?></p>
        </div>
    <?php endif; ?>

    <div class="card" style="max-width: 600px; margin-top: 20px; padding: 20px;">
        <h2>Export Coupons</h2>
        <p>Download all existing coupons as a CSV file. You can edit this file and re-upload it to update coupons.</p>
        <form method="post" action="">
            <input type="hidden" name="cie_action" value="export_csv">
            <?php wp_nonce_field('cie_export_nonce', 'cie_nonce'); ?>

            <div style="margin-bottom: 15px;">
                <p><strong>Filter by Store (Optional):</strong></p>
                <select name="cie_export_store">
                    <option value="">-- All Stores --</option>
                    <?php
                    $stores = get_terms([
                        'taxonomy' => 'store-cat',
                        'hide_empty' => true,
                    ]);
                    if (!is_wp_error($stores) && !empty($stores)) {
                        foreach ($stores as $store) {
                            echo '<option value="' . esc_attr($store->name) . '">' . esc_html($store->name) . '</option>';
                        }
                    }
                    ?>
                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <p><strong>Select Columns to Export:</strong></p>
                <?php
                $columns = [
                    'id' => 'ID',
                    'title' => 'Title',
                    'description' => 'Description',
                    'store' => 'Store',
                    'categories' => 'Categories',
                    'coupon_type' => 'Coupon Type',
                    'coupon_code' => 'Coupon Code',
                    'text_line_1' => 'Discount Text 1',
                    'text_line_2' => 'Discount Text 2',
                    'affiliate_link' => 'Affiliate Link',
                    'terms' => 'Terms',
                    'start_date' => 'Start Date',
                    'expiration_date' => 'Expiration Date',
                    'is_featured' => 'Is Featured',
                    'status' => 'Status'
                ];

                foreach ($columns as $key => $label) {
                    echo '<label style="display:inline-block; margin-right: 15px; margin-bottom: 5px;">';
                    echo '<input type="checkbox" name="cie_export_columns[]" value="' . esc_attr($key) . '" checked> ' . esc_html($label);
                    echo '</label>';
                }
                ?>
            </div>

            <button type="submit" class="button button-primary">Export CSV</button>
        </form>
    </div>

    <div class="card" style="max-width: 600px; margin-top: 20px; padding: 20px;">
        <h2>Import Coupons</h2>
        <p>Upload a CSV file to import or update coupons.</p>
        <p><strong>Notes:</strong></p>
        <ul style="list-style: disc; margin-left: 20px;">
            <li>If <strong>ID</strong> is provided, the existing coupon will be updated.</li>
            <li>If <strong>ID</strong> is empty, a new coupon will be created.</li>
            <li><strong>Store and Categories:</strong> Can be comma-separated for multiple values (e.g.,
                "Fashion,Sports")</li>
            <li><strong>Date Formats Supported:</strong> YYYYMMDD (20241231), DD/MM/YYYY (31/12/2024), YYYY-MM-DD
                (2024-12-31)</li>
            <li><strong>Status:</strong> publish, draft, pending</li>
        </ul>
        <form method="post" enctype="multipart/form-data" action="">
            <input type="hidden" name="cie_action" value="import_csv">
            <?php wp_nonce_field('cie_import_nonce', 'cie_nonce'); ?>
            <p>
                <input type="file" name="cie_import_file" accept=".csv" required>
            </p>
            <button type="submit" class="button button-primary">Import CSV</button>
        </form>
    </div>
</div>