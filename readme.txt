=== AtelierVan for WooCommerce ===
Contributors: ateliervan
Tags: print on demand, t-shirt, apparel, dropshipping, woocommerce
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your store to AtelierVan in one click. Approve the connection in WooCommerce, without copying any key.

== Description ==

AtelierVan prints and ships custom apparel (t-shirts, hoodies, tote bags) designed in your AtelierVan merchant space.

This plugin connects your WooCommerce store to your AtelierVan merchant account:

* **One-click connection.** Click "Connect to AtelierVan", then "Approve" on the standard WooCommerce approval screen. WooCommerce creates the access key itself: you never copy or paste a key.
* **Orders arrive by themselves.** When a customer buys one of your AtelierVan products in your store, the order is sent to AtelierVan, which prints and ships it.
* **Publish your products.** From your merchant space, publish an AtelierVan product to your store: its colours and sizes are created as variations, each with a SKU that links it to AtelierVan.
* **Clear status.** WooCommerce > AtelierVan shows whether the store is connected, when AtelierVan last used its access, and how many order webhooks are active.
* **Disconnect at any time.** One button removes the AtelierVan access key and order webhook from your store.

The plugin adds no script or style to your storefront and stores no settings of its own.

= Requirements =

* WooCommerce 8.0 or later.
* A secure store address (https) and readable permalinks (any option other than "Plain").
* An AtelierVan merchant account.

== External services ==

This plugin connects your store to the AtelierVan service (https://ateliervan.com), which prints and ships the products you sell. The plugin itself never sends data in the background. Data is exchanged only after you act, as follows:

* **When you click "Connect to AtelierVan"**, your browser opens your AtelierVan merchant space. The address of your store is added to the link so it can be filled in for you.
* **When you click "Approve" on the WooCommerce approval screen**, WooCommerce (not this plugin) creates a read/write REST API key and sends it to AtelierVan, as the standard WooCommerce authentication flow does. AtelierVan then uses this key to read your store status, to create an "order created" webhook and to publish the products you choose.
* **When a customer places an order**, WooCommerce sends the order (order number, items, quantities, prices, shipping address, customer name, email address and phone number) to AtelierVan through that webhook, so the order can be printed and shipped.

Clicking "Disconnect" removes the key and the webhook from your store; from then on, nothing is sent.

AtelierVan terms of use: https://ateliervan.com/conditions-utilisation
AtelierVan privacy policy: https://ateliervan.com/confidentialite

== Installation ==

1. Install and activate WooCommerce.
2. Install this plugin from Plugins > Add New, then activate it.
3. Go to WooCommerce > AtelierVan and click "Connect to AtelierVan".
4. In your merchant space, click "Connect with WooCommerce", then "Approve" in WooCommerce.

== Frequently Asked Questions ==

= Do I need to copy API keys? =

No. WooCommerce creates the key when you click "Approve" and sends it directly to AtelierVan.

= Can I disconnect? =

Yes. In WooCommerce > AtelierVan, click "Disconnect". You can also revoke the key yourself in WooCommerce > Settings > Advanced > REST API.

= Does the plugin slow down my store? =

No. It only adds one admin screen. Nothing is loaded on your storefront.

= Is it compatible with High-Performance Order Storage? =

Yes. The plugin does not read or change orders.

== Screenshots ==

1. WooCommerce > AtelierVan, before the connection.
2. The standard WooCommerce approval screen.
3. WooCommerce > AtelierVan, once connected.

== Changelog ==

= 1.0.0 =
* First version: one-click connection, connection status, disconnect.

== Upgrade Notice ==

= 1.0.0 =
First version.
