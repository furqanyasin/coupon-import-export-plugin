=== Coupon Import/Export ===
Contributors: Your Name
Tags: coupon, import, export, csv, acf
Requires at least: 5.0
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Import and export coupons via CSV with support for multiple date formats and column aliases.

== Description ==

Coupon Import/Export is a powerful WordPress plugin that allows you to easily import and export coupons using CSV files. Perfect for managing large numbers of coupons or migrating coupon data.

**Features:**

* Export coupons to CSV with customizable columns
* Import coupons from CSV with automatic date format detection
* Support for DD/MM/YYYY, YYYY-MM-DD, and YYYYMMDD date formats
* Column aliases for flexible CSV headers
* Store filtering for targeted exports
* Update existing coupons or create new ones
* ACF (Advanced Custom Fields) integration

**Supported Column Aliases:**

* `expiration_date`: expiration, expiry, end_date
* `start_date`: start, begin_date
* `is_featured`: featured, is_feature, feature
* `coupon_type`: type
* `coupon_code`: code
* `store`: store_name

== Installation ==

1. Upload the `coupon-import-export` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to 'Coupon IO' in the WordPress admin menu
4. Start importing or exporting coupons!

== Frequently Asked Questions ==

= What date formats are supported? =

The plugin supports:
* YYYYMMDD (e.g., 20241231)
* DD/MM/YYYY (e.g., 31/12/2024)
* YYYY-MM-DD (e.g., 2024-12-31)

= Can I update existing coupons? =

Yes! Include the coupon ID in your CSV file and the plugin will update the existing coupon instead of creating a new one.

= What happens if I leave the expiration date empty? =

Coupons with empty expiration dates are treated as "never expires" and will remain active indefinitely.

== Changelog ==

= 1.0.0 =
* Initial release
* CSV import and export functionality
* Multiple date format support
* Column alias support
* Store filtering

== Upgrade Notice ==

= 1.0.0 =
Initial release.
