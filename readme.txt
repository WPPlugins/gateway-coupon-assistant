=== Gateway Coupon Assistant ===
Contributors: aminh19
Tags: woocommerce, coupon, payment gateway, discount, marketing
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 1.3.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create and manage WooCommerce coupons that are only valid for specific payment gateways. Display promotional banners to boost sales.

== Description ==

Gateway Coupon Assistant enhances your WooCommerce store's marketing capabilities by allowing you to create coupons that are restricted to specific payment gateways. This feature enables you to run targeted promotions, encouraging customers to use certain payment methods, which can help reduce transaction fees or improve cash flow.

The plugin seamlessly integrates with the native WooCommerce coupon system, adding a new "Gateway Restriction" tab to the coupon settings. You can also set up customizable promotional banners that appear on the cart and checkout pages to inform customers about your special gateway-specific offers.

**Key Features:**

*   **Restrict Coupons to Payment Gateways:** Easily select one or more payment gateways for which a coupon should be valid.
*   **Seamless Integration:** Adds a dedicated tab directly into the WooCommerce coupon editor for an intuitive user experience.
*   **Promotional Banners:** Display customizable banners on the cart and checkout pages to advertise your offers.
*   **Advanced Banner Control:** Control where each banner appears (cart, checkout) and set visibility for different devices (desktop/mobile).
*   **Smart Validation:** If a customer applies a valid coupon and then switches to an invalid payment gateway, the coupon is automatically removed, and a clear notification is displayed.
*   **Highly Customizable:** Change banner templates, colors, and messages directly from the settings page.

== Installation ==

Installing Gateway Coupon Assistant is easy. Choose your preferred method below:

**Method 1: Install from your WordPress Dashboard (Recommended)**

1.  Navigate to **Plugins > Add New** from your WordPress admin panel.
2.  In the search bar, type "Gateway Coupon Assistant" and press Enter.
3.  Find the plugin in the search results and click **Install Now**.
4.  After installation is complete, click **Activate**.
5.  Go to **WooCommerce > Gateway Coupons** to configure the plugin settings.

**Method 2: Manual Installation**

1.  Download the plugin ZIP file from the WordPress.org plugin repository.
2.  Navigate to **Plugins > Add New** from your WordPress admin panel.
3.  Click the **Upload Plugin** button at the top of the page.
4.  Select the ZIP file you downloaded and click **Install Now**.
5.  After installation is complete, click **Activate**.

That's it! You are now ready to create your first gateway-specific coupon.

== How to Use ==

Creating a gateway-specific coupon is simple:

1.  **Create or Edit a Coupon:**
    *   Navigate to **WooCommerce > Coupons** in your WordPress dashboard.
    *   Create a new coupon or edit an existing one.

2.  **Set the Restriction:**
    *   In the "Coupon data" section, click on the **Gateway Restriction** tab.
    *   From the "Allowed Payment Gateways" dropdown, select one or more payment gateways where this coupon should be valid.
    *   Save or update the coupon.

3.  **Configure the Promotional Banner (Optional):**
    *   Go to **WooCommerce > Gateway Coupons**.
    *   In the "Main Banner Content" tab, enter the coupon code you want to feature in the banner.
    *   Customize the banner message, template, and colors.
    *   In the "Banner Display Locations" tab, choose where you want the banner to appear (cart page, checkout page, etc.) and set device visibility.
    *   Save the settings.

That's it! The plugin will now automatically validate the coupon against the customer's chosen payment method during checkout.

== Frequently Asked Questions ==

= Can I set a maximum discount amount for percentage coupons with this plugin? =

Yes! As of version 1.1.0, you can set a "Discount Cap" for any coupon that uses the "Percentage discount" type. Simply go to the "Gateway Restriction" tab when editing a coupon, and you will find the field to set a maximum limit for the discount amount. This field will only appear for percentage-based coupons.

= Does this plugin work with any payment gateway? =

Yes, it automatically detects all active payment gateways in your WooCommerce store and lists them in the restriction settings.

= Can I restrict a coupon to multiple gateways? =

Absolutely. The "Allowed Payment Gateways" field is a multi-select box, allowing you to choose as many gateways as you need.

= What happens if a customer changes their payment method after applying a coupon? =

The plugin intelligently re-validates the cart. If the new payment method is not allowed for the applied coupon, the coupon will be automatically removed, and a notification will inform the customer why.

== Screenshots ==

1. The "Gateway Restriction" tab in the coupon editor.
2. The main settings page with banner configuration.
3. Example of a promotional banner on the checkout page.

== Changelog ==

= 1.3.1 =
* Feature: Restrict coupons to selected users with searchable usernames.
* Bug fixes and various improvements.

= 1.3.0 =
* Feature: Added full compatibility with WooCommerce Cart and Checkout Blocks (Gutenberg).
* Enhancement: Synchronized coupon application with the WooCommerce Block Store API.
* Tweak: Declared compatibility with WordPress 7.1 and WooCommerce 11.1.0.
* Tweak: Cleaned and standardized code structure.

= 1.2.0 =
* Enhancement: Improved the functionality of the promotional banner with a "Click to Apply" feature for coupon codes.

= 1.1.0 =
* New Feature: Added a "Discount Cap" field for "Percentage discount" type coupons.
* Enhancement: The field is context-aware and only appears when the "Percentage discount" type is selected.

= 1.0.0 =
* Initial release.
