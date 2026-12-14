=== Blogger Bank for WooCommerce ===
Contributors: bbankpl
Tags: influencer marketing, influencers, creators, ugc, marketing
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn your WooCommerce products into influencer campaigns. Creators apply, you choose who promotes your product.

== Description ==

Blogger Bank is a marketplace where brands meet creators from Instagram, TikTok and YouTube. This plugin connects your WooCommerce shop to your Blogger Bank brand account, so you can start a campaign from any product in a few clicks.

* **Campaign from a product.** Pick a product and its name, description, photos and link fill the campaign brief for you.
* **Creators come to you.** Creators who fit your brief apply. You see their audience and choose who promotes the product.
* **Pay for accepted work.** Money for a collaboration is held safely and released only after you accept the creator's content.
* **Read-only, products only.** Blogger Bank gets a read-only WooCommerce key, and the plugin limits that key to products and basic shop details. It cannot read orders or customers and cannot change anything in your shop.

= How it works =

1. Install the plugin and open **Marketing → Blogger Bank**.
2. Click **Connect to Blogger Bank**. Sign in, or create a free brand account.
3. WooCommerce asks you to approve read-only access for Blogger Bank. Its screen lists everything a read-only key could reach; the plugin limits the Blogger Bank key to products. Approve it.
4. Choose a product, check the brief, publish the campaign.

You can also start from the product list: hover over a product and click **Promote with creators**.

Publishing campaigns may need a paid Blogger Bank plan. Plans and prices: https://blogger-bank.com/pl/cennik

== External services ==

This plugin connects your shop to Blogger Bank (https://blogger-bank.com), a service run by Blogger Bank sp. z o.o. It is needed to create influencer campaigns from your products.

What is sent, and when:

* **When you click "Connect to Blogger Bank"**, your browser opens blogger-bank.com with your shop's address and the address of this admin page, so Blogger Bank knows which shop to connect and where to bring you back. WooCommerce then shows its own page where you approve access; after you approve, WooCommerce creates a read-only REST API key and sends it to Blogger Bank (api.blogger-bank.com).
* **While the shop is connected**, Blogger Bank uses that key to read your products (name, description, price, photos, link, category) and basic shop details (shop name, address, administrator e-mail, language, currency), only when you browse products or create a campaign in Blogger Bank.
* **When you click "Disconnect the shop", or deactivate or delete the plugin**, the plugin deletes the key and sends your shop's address to api.blogger-bank.com, so the shop disappears from your Blogger Bank account.

Blogger Bank terms of service: https://blogger-bank.com/pl/terms-of-use
Blogger Bank privacy policy: https://blogger-bank.com/pl/privacy-policy

== Frequently Asked Questions ==

= Can Blogger Bank see my orders or customers? =

No. WooCommerce's read-only key could in principle read orders and customers, so the plugin blocks the Blogger Bank key everywhere except products, the shop's currency and basic shop details. Blogger Bank never asks for anything else.

= How do I disconnect? =

Open Marketing → Blogger Bank and click "Disconnect the shop", or deactivate the plugin. The API key is deleted at once. You can also delete it yourself in WooCommerce → Settings → Advanced → REST API.

= Does it work with variable products? =

Yes. The campaign uses the product's main name, description, photos and price; creators get the product link.

= My shop shows "Blogger Bank could not read your shop" =

Blogger Bank reads your shop through the WordPress REST API. Make sure Settings → Permalinks is not set to "Plain", and that a security plugin or your host does not block /wp-json/ for API keys.

== Screenshots ==

1. Marketing → Blogger Bank before connecting.
2. WooCommerce asks you to approve read-only access.
3. Choosing a product in Blogger Bank.
4. "Promote with creators" in the product list.

== Changelog ==

= 1.0.0 =
* First release: connect the shop, start a campaign from a product.
