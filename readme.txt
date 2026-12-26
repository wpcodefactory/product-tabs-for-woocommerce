=== Additional Custom Product Tabs for WooCommerce ===
Contributors: wpcodefactory, anbinder, karzin, omardabbas, aegkr
Tags: woocommerce, product tabs, product, tab, tabs
Requires at least: 4.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Manage product tabs in WooCommerce. Beautifully.

== Description ==

**Additional Custom Product Tabs for WooCommerce** lets you add your own tabs to the product page and change the tabs that WooCommerce adds.

* Add **custom product tabs** to all products, to some products or categories, or to one product.
* Change or remove the **standard product tabs** of WooCommerce.
* Add an **FAQ tab** with questions and answers.
* Write a tab with **AI** (optional).
* Show product data in a tab with **shortcodes**.

### &#9989; Custom Product Tabs ###

For each custom product tab you can set:

* Tab's **title**.
* Tab's **ID**, for a link that opens the tab, e.g., `#tab-size-guide`.
* Tab's **position**.
* Tab's **content**, with the WordPress editor or as text. Shortcodes of other plugins work too, e.g., contact forms and videos.

For each tab for all products you can also set the **products and categories to show or hide** it for. Category rules can cover subcategories.

You can add as many tabs as you need.

### &#9989; FAQ Tabs ###

Set the type of a tab to "Questions and answers", and add your questions. Shoppers click a question to open the answer. It works without JavaScript, and uses the fonts and colors of your theme.

### &#9989; Write with AI (Optional) ###

Click "Write with AI" next to a tab to get a first text, or questions and answers: care, size, shipping, how to use, and more. It uses the facts of your product, and marks the facts that are missing, so you can fill them in. The text goes into the field, and nothing is saved until you save.

AI works with WPFactory AI credits. The plugin does everything else without it.

### &#9989; Standard WooCommerce Product Tabs ###

For the standard WooCommerce product tabs ("Description", "Additional information" and "Reviews") you can:

* **Remove** the tab from all products.
* Change the tab's **position**.
* Change the tab's **title**.

### &#9989; Variations Tabs ###

* Add a tab for each variation of a variable product.

### &#9989; Shortcodes ###

In tab titles and content you can use the plugin's shortcodes. For example, you can show a custom field of each product in one tab for all products:

`
[alg_wc_pt_product_meta key="my_custom_field"]
`

Or the stock quantity:

`
Stock: [alg_wc_pt_product_function name="get_stock_quantity"]
`

### &#127942; Pro Version ###

With [Additional Custom Product Tabs for WooCommerce Pro](https://wpfactory.com/item/product-tabs-for-woocommerce-plugin/) you can also:

* Write a tab for **all products of a category** with AI: you get drafts to review, and shoppers see only what you approve.
* Write **question sets** once, and use them in the FAQ tab for categories, tags or brands.
* Show or hide a tab by product **tag** or **brand**.
* Show a tab only to chosen **user roles**, or only to guests.
* Set a **start date** and an **end date** for a tab.
* Remove the standard tabs from **chosen products or categories** only.

### &#128472; Feedback ###

* We are open to your suggestions and feedback. Thank you for using or trying out one of our plugins!
* [Visit plugin site](https://wpfactory.com/item/product-tabs-for-woocommerce-plugin/).

### &#8505; More ###

* The plugin is **"High-Performance Order Storage (HPOS)"** compatible.

== Installation ==

1. Upload the entire plugin folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Go to "WPFactory > Product Tabs".

== External services ==

This plugin can use WPFactory AI (https://ai.wpfactory.com), a service by WPFactory, for its AI features, paid with WPFactory credits. Nothing is sent until a site administrator connects the site on the AI Credits screen with an email address and a 6-digit code sent to it. When connecting, the site address and that email address are sent. After that, the text of each AI request the plugin makes is sent when a user starts it; WPFactory AI passes it to Anthropic, its AI provider, to produce the answer. WPFactory AI keeps only numbers about each request (tokens, credits, time), never its content. Terms: https://wpfactory.com/terms-conditions/#wpfactory-ai Privacy: https://wpfactory.com/privacy-policy/#wpfactory-ai

For product tabs, a request has the name of the store and its language, the title of the tab and your notes, and for one product its name, descriptions, categories, attributes, weight and size. For a tab for all products, or about shipping, it also has the currency, the shipping methods and the texts of your terms and refund pages. No customer or order data is sent.

== Screenshots ==

1. Plugin admin area.
2. Setting product tabs on per product basis.

== Changelog ==

= 2.0.0 - 26/12/2026 =
* Fix - Forms and videos from the shortcodes of other plugins were missing in the tabs.
* Fix - Tab titles with quote marks were cut when a product was saved.
* Fix - Tabs were hidden on all products when the "IDs" type was selected and the fields were empty.
* Fix - Backslashes were removed from the tabs content when a product was saved.
* Fix - "Total number of custom tabs" set to 0 on a product was ignored.
* Fix - A product's own tab was empty when the product was shown inside another page.
* Security - Shortcodes outside of the product tabs no longer show hidden data of products that the author of the page cannot edit.
* Dev - Settings page has a new, simpler design, and works well on phones.
* Dev - FAQ tabs: a tab can have questions and answers. For all products and per product.
* Dev - "Write with AI" for the text or the questions of a tab (optional, with WPFactory AI credits).
* Dev - Custom Tabs: All Products - The WordPress editor can be used for the content.
* Dev - Custom Tabs: All Products - Category rules can cover subcategories.
* Dev - Custom Tabs: All Products - "Show" rules can be combined: all must match, or one is enough.
* Dev - Custom Tabs: All Products - A warning is shown when two tabs have the same ID.
* Dev - Custom Tabs: All Products - Products are found with a search. The page opens fast in stores with many products.
* Dev - Shortcodes - `[alg_wc_pt_product_function]` - More functions allowed, e.g., `is_in_stock`, `get_date_created`.
* Dev - WPFactory AI - Library added (v1.8.0).
* Dev - WPFactory Cross-Selling - Library updated (to v1.2.4).
* Requires at least: 4.7.
* Tested up to: 7.2.

= 1.8.1 - 23/11/2026 =
* WC tested up to: 11.3.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.4).

= 1.8.0 - 07/10/2026 =
* Dev - Output escaped.
* Dev - Input sanitized.
* Dev - Nonces added.
* Dev - User capability checks added.
* Dev - Shortcodes - `[alg_wc_pt_product_function]` - Allowed functions filters added.
* Dev - Shortcodes - `[alg_wc_pt_product_add_to_cart_url]` shortcode added.
* Dev - The free plugin version can now handle an unlimited number of custom product tabs.
* Dev - Code refactoring.
* Dev - Coding standards improved.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.3).
* Dev - WPFactory Cross-Selling - Library updated (to v1.1.7).
* Dev - WPFactory Key Manager - Library updated (to v1.1.1).
* WC tested up to: 11.1.
* Tested up to: 7.1.
* Requires PHP: 7.4.

= 1.7.5 - 23/05/2026 =
* WC tested up to: 10.7.
* Tested up to: 7.0.

= 1.7.4 - 05/09/2025 =
* Fix - Vulnerability in the `[alg_wc_pt_translate]` shortcode.
* WC tested up to: 10.1.

= 1.7.3 - 08/07/2025 =
* Dev - WPFactory Admin Menu - Library updated.
* Dev - WPFactory Admin Menu - Icon added.
* Dev - WPFactory Recommendations - Moved to the `init` hook.
* Dev - WPFactory Key Manager - Moved to the `init` hook.
* WC tested up to: 9.9.

= 1.7.2 - 01/05/2025 =
* Fix - Translation domain loading triggered too early.
* Dev - General - Advanced - "HTML paragraph tags" option added (defaults to `no`).
* Dev - Key Manager - Library updated.
* WC tested up to: 9.8.
* Tested up to: 6.8.

= 1.7.1 - 27/03/2025 =
* Fix - Cross-Site Scripting (XSS) vulnerability.
* WC tested up to: 9.7.

= 1.7.0 - 21/02/2025 =
* Dev - Plugin settings moved to the "WPFactory" menu.
* Dev - "Recommendations" added.
* Dev - "Key Manager" added.
* Dev - Shortcodes - `[alg_wc_pt_translate]` - Process shortcodes in the content.
* Dev - Code refactoring.
* Dev - Coding standards improved.
* WC tested up to: 9.6.
* Tested up to: 6.7.

= 1.6.2 - 30/07/2024 =
* WC tested up to: 9.1.
* Requires Plugins: woocommerce.

= 1.6.1 - 20/05/2024 =
* WC tested up to: 8.8.
* Tested up to: 6.5.

= 1.6.0 - 06/01/2024 =
* Dev - "High-Performance Order Storage (HPOS)" compatibility.
* Dev - PHP 8.2 compatibility - "Creation of dynamic property is deprecated" notice fixed.
* Dev - Code refactoring.
* WC tested up to: 8.4.

= 1.5.6 - 20/11/2023 =
* Plugin name updated.

= 1.5.5 - 20/11/2023 =
* WC tested up to: 8.3.
* Tested up to: 6.4.

= 1.5.4 - 25/09/2023 =
* WC tested up to: 8.1.
* Tested up to: 6.3.
* Plugin icon, banner updated.

= 1.5.3 - 18/06/2023 =
* WC tested up to: 7.8.
* Tested up to: 6.2.

= 1.5.2 - 09/11/2022 =
* WC tested up to: 7.1.
* Tested up to: 6.1.
* Readme.txt updated.
* Deploy script added.

= 1.5.1 - 02/03/2022 =
* Dev - Minor code refactoring.
* WC tested up to: 6.2.
* Tested up to: 5.9.

= 1.5.0 - 22/09/2021 =
* Dev - Admin settings restyled ("General", "Standard Tabs", etc. sections).
* Dev - Properly sanitizing all input in admin settings now.
* Dev - Plugin is initialized on the `plugins_loaded` action now.
* Dev - Code refactoring.
* WC tested up to: 5.7.
* Tested up to: 5.8.

= 1.4.1 - 02/03/2021 =
* Fix - JS file minification bug fixed.
* WC tested up to: 5.0.

= 1.4.0 - 19/01/2021 =
* Dev - "Variations Tabs" section added.
* Dev - Standard Tabs - Shortcodes are applied in "Title" options now.
* Dev - Standard Tabs - "Enable section" option added (defaults to `yes`).
* Dev - Custom Tabs: All Products - "Enable section" option added (defaults to `yes`).
* Dev - Shortcodes - `[alg_wc_pt_product_function]` shortcode added.
* Dev - Shortcodes - `[alg_wc_pt_product_meta]` shortcode added.
* Dev - Shortcodes - `[alg_wc_pt_translate]` shortcode alias added (i.e., same as `[alg_wc_cpt_translate]`).
* Dev - Localization - `load_plugin_textdomain()` moved to the `init` action.
* Dev - JS file minified.
* Dev - Code refactoring.
* Dev - Admin settings restyled and descriptions updated.
* Tested up to: 5.6.
* WC tested up to: 4.9.

= 1.3.0 - 03/01/2020 =
* Dev - Tab "ID" options added.
* Dev - Triggering tab open with JavaScript now.
* Dev - Multi-language (i.e., WPML/Polylang) shortcode `[alg_wc_cpt_translate]` added.
* Dev - Code refactoring.
* Dev - Admin settings restyled and descriptions updated.
* WC tested up to: 3.8.
* Tested up to: 5.3.

= 1.2.0 - 06/06/2019 =
* Dev - Admin Settings - "Reset Settings" option added.
* Dev - Admin settings restyled.
* Dev - Code refactoring.
* Tags updated.
* Plugin URI updated.
* Tested up to: 5.2.
* WC tested up to: 3.6.

= 1.1.3 - 10/04/2018 =
* Dev - All Products Tabs - "Products Show/Hide Options Type" option added (Multiselect / IDs / SKUs).
* Dev - Shortcodes are now processed in all custom tabs titles.

= 1.1.2 - 05/04/2018 =
* Dev - All Products Tabs - "Add SKU to Products Lists" option added.
* Dev - All Products Tabs - "Content" now accepts all HTML tags.
* Dev - All Products Tabs - Settings minor restyling.
* Dev - "WC tested up" added to the plugin header.
* Dev - Settings array is saved as main class property.

= 1.1.1 - 24/07/2017 =
* Dev - WooCommerce v3 compatibility - Product ID.
* Dev - `WP_Query` optimized to return `ids` only.
* Plugin URI updated.
* Plugin header ("Text Domain" etc.) updated.

= 1.1.0 - 17/12/2016 =
* Fix - `load_plugin_textdomain()` moved from `init` hook to constructor.
* Fix - General - Tab active link fixed.
* Dev - Version system added.
* Dev - Multisite compatibility added.
* Dev - Language (POT) file added.
* Dev - Custom Product Tabs: per Product - "Enable WP Editor" option added.
* Dev - Code refactoring.
* Tweak - Language domain name changed.
* Tweak - Donate link added.

= 1.0.0 - 02/10/2015 =
* Initial Release.

== Upgrade Notice ==

= 1.0.0 =
This is the first release of the plugin.
