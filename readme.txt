=== Vanquish Shipping Tracking – Order Tracking & Carrier Links for WooCommerce ===
Contributors: vanquish83, freemius
Tags: order tracking, carrier tracking link, parcel tracking, shipment tracking, custom carrier
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.5.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tracking numbers on WooCommerce orders and emails: 1,700+ carriers with logos, a direct tracking link and a Track button. No account needed.

== Description ==

Every parcel you ship brings the same question: where is my order? Vanquish Shipping Tracking for WooCommerce answers it before it is asked. Add a carrier and a tracking number to an order, and your customer finds them in the order emails and on their order page — with the carrier's logo and a link to the carrier's tracking page, the tracking number already filled in whenever the carrier supports it.

https://youtu.be/iEEYwf22_6U

**HPOS compatible** · **1,700+ carriers, with logos** · **Works with ShipStation** · **Shipment Tracking API compatible** · **No account, no API key, no data sent** · **WPML & Polylang ready**

= How it works =

1. Install and activate the plugin. WooCommerce is the only requirement.
2. Under **Shipping Tracking → Shipping companies**, switch on the carriers you ship with. You can skip this: until you choose, every carrier is offered.
3. Open an order, pick the carrier, type the tracking number and press Update — or let ShipStation or your shipping service send it: it lands on the order by itself.
4. Your customer gets the tracking — with a link straight to the carrier — in the order emails and on their order page.

= Switching from WooCommerce Shipment Tracking? =

Your tools keep working: shipping services, label printers and ERPs that send tracking to WooCommerce Shipment Tracking find the same API here, and ShipStation is supported out of the box. The tracking already on your orders comes across by itself, and the extension's own data is left where it is — so trying this plugin costs you nothing.

= Free, with no strings attached =

Everything in the free version works without an account, an API key or a subscription, and sends no data anywhere: custom carriers, logos, the message editor and the customer tracking form included.

= Premium: your customers follow the parcel without leaving your store =

The free version sends your customer to the carrier's website. Premium brings the whole journey onto your own order page:

* **Live shipment status** — picked up, in transit, out for delivery, delivered — shown as a timeline drawn by your store, in your theme, not a widget embedded from someone else's site.
* **Emails at the moments that matter** — "out for delivery", "available for pickup", "delivered", sent as real WooCommerce emails — and an alert for you when a parcel reports a problem or stops moving.
* **Every parcel of an order**, each with its own link and its own timeline.

It runs on your own AfterShip, TrackingMore or track123 account: you bring the API key, requests go straight from your store to the service.

No account with a tracking service? The **17TRACK widget** shows the steps of the parcel on the same page with nothing to set up, in 17TRACK's own box.

= Free features =

**Carriers**

* **1,700+ predefined carriers worldwide**, most of them with their logo, each linking to its own tracking page. For about 400 of them the link opens the parcel directly, with the tracking number already filled in.
* **A universal tracking page for the others** — optionally, the carriers that have no direct link (or all of them) open Track123 or 17TRACK with the tracking number already filled in. These are free pages of other companies, with their own brand and ads.
* **Only the carriers you use** — pick them from a searchable grid showing each carrier's logo, country and a "Direct link" mark, so the order screen offers three carriers instead of 1,700.
* **A default carrier**, optionally, preselected on orders that have no tracking yet.
* **Your own carriers** — a local courier, your own deliveries — with a tracking URL template that takes the tracking code, the postcode and the country.

**What your customers see**

* **The tracking in the standard WooCommerce order emails** and on the order details / My Account page: the carrier's logo and name, the tracking number and link, and a "Track shipment" button in your email colours.
* **Guest customers too**: the tracking also appears on the order confirmation page, which needs no login, and the `[vanstr_tracking_form]` shortcode lets anyone look up an order with its number and billing email. Failed attempts are rate limited.
* **You decide where and when**: which order statuses show the tracking, whether it goes into the emails, and whether it sits before or after the order table — separately for the emails and the order page.

**Messages**

* **Two fully editable messages**, one for the order page and one for the emails, with a visual editor and a **live preview** beside it, in your WooCommerce email colours, with one parcel or two, at desktop or phone width.
* **Placeholders you insert with a click**: the carrier's logo and name, the tracking number and link, the "Track shipment" button, the order number (`[order_id]`), the order page and the dispatch date.
* **Three ready-made messages to start from**: one click fills the editor, and from there the text is yours to change.
* **A box of its own in the emails**: the tracking sits in a bordered block, set apart from the order details around it.
* **Multilingual ready**: with WPML or Polylang active, every customer-facing message can be entered in each language, one tab per language.

**Built for the way a shop ships**

* **Carrier, tracking number and dispatch date** in the **Shipping tracking** box, in the side column of the order screen, with a "Track this shipment" link to check the parcel.
* **The dispatch date can start on today's date**, for shops that enter the tracking on the day they ship.
* **Mark the order as completed with one switch**, at the bottom of the same box, on orders that are not completed yet.
* **An order note every time the tracking is added or changed**, timestamped by WooCommerce — a record of when each parcel was booked, kept where your customers never see it.
* **A tracking column** in the admin orders list: the status, carrier, tracking link and dispatch date of each shipment in one compact box, with each shipment marked **Shipped** or **Not shipped** — no extra order statuses to clutter your reports.

**Works with your shipping tools**

* **A REST API compatible with WooCommerce Shipment Tracking** — shipping services, label tools and ERPs built to send tracking to the official WooCommerce Shipment Tracking extension send it to this plugin just the same, with nothing to set up. Active whenever neither that extension nor Advanced Shipment Tracking is installed.
* **ShipStation** — the tracking ShipStation for WooCommerce reports when it ships an order is added automatically, and ShipStation's own tracking note is kept private, so your customer is not told twice.
* **One tracking per order in the free version** — when a service sends a second one for the same order, it is kept on the order, never lost, and you are told: on the order itself, in the admin, and in a summary email at most once a day, which you can turn off.

**For developers and for switching plugins**

* **`vanstr_set_tracking()`**, a documented function for attaching tracking from your own code when your warehouse software or carrier plugin books the parcel.
* **Automatic migration** of your settings and each order's tracking from the legacy "WooCommerce Shipping Tracking" (CodeCanyon) plugin.

= Premium features =

* **In-site shipping timeline** — show the live shipment status (picked up, in transit, out for delivery, delivered…) as a timeline on the order page, drawn by your own site rather than embedded from the provider. Bring your own API key from AfterShip, TrackingMore or track123; requests go straight from your site to the service you chose. Includes a one-click connection test.
* **Tracking without an account** — as an alternative to the timeline, the 17TRACK widget shows the steps of each parcel on the order page with no account and no API key. It is 17TRACK's own widget, with its logo and an advertising banner that cannot be removed, and it does not feed the status emails, the alerts or the orders list.
* **Multiple shipments per order** — added with **+ Add shipment**, each parcel with its own carrier, tracking number, dispatch date, note and the products it contains. Every further tracking a shipping service or ShipStation sends becomes one, and those the free version kept appear by themselves. On the order screen each parcel folds into a row you open with a click, and the box tells you when a product is in no parcel.
* **Works with Vanquish Multiple Addresses** — with the Premium of both plugins, an order split by destination opens here with one shipment per destination and its products already assigned: you only type the tracking numbers.
* **PayPal tracking** — with WooCommerce PayPal Payments, the tracking of each order paid through it is added to the PayPal transaction, whether you type it in, import it or a shipping service sends it. PayPal takes the tracking into account when releasing held payments and settling "item not received" disputes.
* **Per-product tracking** — when a shipment is tied to specific products, its tracking link is shown next to those products on the order page and in the emails (can be turned off).
* **Shipping estimates for products** — show an estimated shipping (dispatch) date on the product page, cart, checkout, order and emails, computed from rules you set per product, category or tag (shipping days, cut-off hour, processing days, holidays, optional date range), with a configurable out-of-stock text. The `[vanstr_estimated_date]` shortcode places it anywhere, with `product_id` to choose the product.
* **Delivery estimates for shipping methods** — attach a "3–5 days" style estimate to each shipping method, shown with the method in the cart and at checkout. Works in both the block and the classic checkout.
* **Requested delivery date** — let customers pick a preferred delivery date (and an optional merchant-defined time slot) at checkout, within the window you configure. Works in both the block and the classic checkout; editable from the admin order screen.
* **CSV import** — drag and drop a CSV of tracking codes (one row per shipment, separator detected on its own) and say how its dates are written, so 07/09 is never read the wrong way round. An optional scheduled import fetches a CSV from a URL you configure.
* **Quick assign** — fill in tracking for many orders from a single screen: set the carrier, the date and the customer email once for the whole batch, scan or type each number and press Enter for the next row, and see on every row whether it is ready, incomplete or untouched before you save. With filters and an optional status change after saving.
* **"Order shipped" notification email** — a real WooCommerce email, configured under WooCommerce → Settings → Emails like any other.
* **Automatic shipment monitoring** — check your tracked shipments on a schedule: tell customers when their parcel is out for delivery, available for pickup or delivered, and be alerted yourself when one reports a problem or stops moving for a number of days you choose. Each event is announced once per shipment. What the carrier reports also shows in the orders list (in transit, out for delivery, delivered, exception), with each order summed up as shipped, partially shipped or delivered.

Questions before buying Premium? Ask at [vanquishplugins.com/support/pre-sales](https://vanquishplugins.com/support/pre-sales/?plugin=34506).

Screenshots, plans and answers on the plugin's page: [vanquishplugins.com/plugins/shipping-tracking](https://vanquishplugins.com/plugins/shipping-tracking/).

Carrier names and logos are trademarks of their respective owners, shown only to identify each carrier. The logos ship with the plugin: displaying them never contacts any external server.

== External services ==

**The free version does not send any data to external services.** It only builds links, which the customer opens in their own browser: by default, links to the carriers' own tracking pages.

If you choose so under **Shipping Tracking → Settings → Tracking link** (off by default), those links open a universal tracking page instead, with the tracking number in the address. Your site still sends nothing: the customer opens the page by clicking the link. These are free services of other companies, subject to their own terms:

* Track123 — [https://www.track123.com/](https://www.track123.com/) ([terms](https://www.track123.com/en/termsOfService), [privacy](https://www.track123.com/privacy))
* 17TRACK — [https://www.17track.net/](https://www.17track.net/) ([privacy](https://www.17track.net/en/about/privacy), [copyright notice](https://www.17track.net/en/about/copyright))

The **premium version** can connect to external services. All of them are configured and controlled entirely by you:

1. **Tracking providers (in-site timeline).** When you enable the shipping timeline and select a provider, the plugin sends the order's tracking number and carrier code to that provider's API to retrieve the shipment status, using your own account's API key. No data is sent until you enter an API key and select the provider. Supported providers:
   * AfterShip — [https://www.aftership.com/](https://www.aftership.com/) ([terms](https://www.aftership.com/legal/terms-of-service), [privacy](https://www.aftership.com/legal/privacy))
   * TrackingMore, operated by CWILL — [https://www.trackingmore.com/](https://www.trackingmore.com/) ([terms](https://www.cwill.com/terms-of-service/), [privacy](https://www.cwill.com/privacy-policy/))
   * track123 — [https://www.track123.com/](https://www.track123.com/) ([terms](https://www.track123.com/en/termsOfService), [privacy](https://www.track123.com/privacy))
2. **17TRACK widget.** If you choose the 17TRACK widget instead of a provider, the order page and the tracking form load 17TRACK's script in your customer's browser, which shows each parcel in a frame served by 17TRACK. The browser sends 17TRACK the tracking number, the address of your site and, as with any embedded content, its IP address. Nothing is loaded until you select the widget. 17TRACK's privacy policy is linked above.
3. **Scheduled CSV import.** If you enable the scheduled bulk import, the plugin periodically downloads a CSV file from the URL that you configure (typically a feed published by your own warehouse or fulfilment service). No data is sent to that URL; the file is only fetched.
4. **PayPal.** When WooCommerce PayPal Payments is active, the tracking number and carrier name of each order paid through it are passed to that plugin, which adds them to the order's PayPal transaction with your own PayPal account. Nothing is sent for orders paid any other way. PayPal — [https://www.paypal.com/](https://www.paypal.com/) ([terms](https://www.paypal.com/us/legalhub/paypal/useragreement-full), [privacy](https://www.paypal.com/us/legalhub/paypal/privacy-full))

= More WooCommerce plugins by Vanquish =

* [Vanquish Upload Files for WooCommerce](https://wordpress.org/plugins/vanquish-upload-files-for-woocommerce/) - let customers upload files (even large ones) on the product, cart, checkout and order pages, for custom, personalized and print-on-demand products.
* [Vanquish Multiple Addresses for WooCommerce](https://wordpress.org/plugins/vanquish-multiple-addresses-for-woocommerce/) - give customers an address book: save multiple addresses, pick one at checkout, and ship each product to a different address.
* [Vanquish Attach Me - Order & Product Attachments for WooCommerce](https://wordpress.org/plugins/vanquish-attach-me-for-woocommerce/) - attach files to orders and products, show them to the customer and send them with the order emails.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/vanquish-shipping-tracking-for-woocommerce` directory, or install the plugin through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Make sure WooCommerce is installed and active.
4. Configure the plugin from the "Shipping Tracking" menu.

== Frequently Asked Questions ==

= How do I add a tracking number to an order? =

Open the order under **WooCommerce → Orders**. The "Shipping tracking" box sits in the side column: pick the carrier, type the tracking number, add the dispatch date if you like, and press Update. A "Track this shipment" link appears under the number so you can check it straight away. In the premium version you can also fill in many orders from one screen (Quick assign) or import them from a CSV.

= Where do my customers see the tracking? =

In the WooCommerce order emails — before or after the order table, as you prefer — and on the order details page in My Account. Guest customers have no account, so they see it on the order confirmation page, which needs no login; the `[order_url]` placeholder of the messages takes them there. You choose which order statuses show the tracking under **Shipping Tracking → Settings**.

= My carrier isn't in the list. Can I add it? =

Yes, in the free version. Under **Shipping Tracking → Shipping companies → Custom companies**, give it a name and a tracking URL template: `%s` becomes the tracking number, and `%post_code` and `%country_code` the order's postcode and country. Leave the URL empty for a carrier with no online tracking, such as your own deliveries: the "Track shipment" button is then left out.

= The link of my carrier opens a generic page, not the parcel. Can I change that? =

Yes. Most carriers of the list only have a generic tracking page, where your customer has to type the number again. Under **Shipping Tracking → Settings → Tracking link** you can send the link to a universal tracking page instead — Track123 or 17TRACK — which finds the carrier from the number and opens the parcel. Use it only for the carriers that have no direct link, so the others keep their own page, or for all of them; a table on the same screen shows where the link of each of your carriers will go. Your own custom carriers always keep the link you wrote for them.

Good to know before you turn it on: these are free pages of other companies, so they show their own brand and ads. They open in your customer's language when they offer it, in English otherwise, and the updates written by the carrier stay in the carrier's language.

= Can I add more than one tracking number to an order? =

In the premium version, yes: an order can have several shipments, each with its own carrier, tracking number, dispatch date, note and the products it contains, and each is shown to the customer with its own link. The free version has one shipment per order; a second tracking sent by a shipping service is kept on the order and shown to your customer as soon as you switch to premium.

= Can I try the plugin before buying Premium? =

Yes, and it is strongly recommended. The free version on WordPress.org is the same plugin with fewer features: install it on your own site, with your own theme, and check that the tracking fits your order emails and your order pages before upgrading. Premium adds features on top of it, on the same foundations.

= Where can I ask questions about Premium before buying? =

On the pre-sales form at [vanquishplugins.com/support/pre-sales](https://vanquishplugins.com/support/pre-sales/?plugin=34506), which needs no license. The WordPress.org support forum is for questions about the free version.

= Does it work with ShipStation and other shipping services? =

Yes. ShipStation for WooCommerce reports the tracking of each shipment, and the plugin adds it to the order by itself. Services, label tools and ERPs that send tracking to the official WooCommerce Shipment Tracking extension find the same REST API here (`/wp-json/wc/v3/orders/<id>/shipment-trackings`, and the `wc/v1`, `wc/v2` and `wc-shipment-tracking/v3` versions of it), so they work unchanged. The carrier they name is matched to the plugin's list; one it does not know becomes a custom company, with the link that came with it. If WooCommerce Shipment Tracking or Advanced Shipment Tracking is active, the API is left to them.

= I use WooCommerce Shipment Tracking. Can I switch without losing the tracking? =

Yes. Deactivate it and activate this plugin: the tracking of each order is brought over the first time the order is shown — in the admin, an email or the customer's order page — so there is no bulk job to run. The extension's own data is left untouched, so switching back loses nothing. Orders with more than one tracking keep them all: the premium version shows each one to your customer, the free version shows the first and keeps the others on the order.

= Can the tracking be sent to PayPal? =

Yes, in the premium version, for orders paid through WooCommerce PayPal Payments (version 3.1.0 or later). Every tracking added to such an order — typed in, imported, or sent by ShipStation or another service — is added to its PayPal transaction, and a note on the order says so. If PayPal cannot take it yet, for example because the payment is only authorised and not captured, the note says why and it is sent again the next time the order's tracking changes.

= Can I import tracking numbers in bulk? =

In the premium version, under **Shipping Tracking → Bulk tracking**. Drop in a CSV with one row per shipment — comma, semicolon or tab separated — and say how its dates are written (DD/MM/YYYY, MM/DD/YYYY or YYYY-MM-DD), so a date like 07/09 is never read the wrong way round. An order whose date cannot be read is reported and left untouched. A scheduled import can also fetch the CSV from a URL on its own, typically a feed published by your warehouse. In the free version, `vanstr_set_tracking()` (below) lets your own code do the same.

= Does it work without a third-party account? =

Yes. The free version links to the carriers' tracking pages — or, if you choose so, to a universal tracking page (Track123 or 17TRACK) — and needs no external account or API key. In the premium version, the shipment status on the order page is the only feature that uses a tracking service: with your own API key, or through the 17TRACK widget, which needs no account.

= Can customers look up their own tracking? =

Yes. The `[vanstr_tracking_form]` shortcode puts a small form on any page: the customer enters an order number and the billing email of that order, and gets the tracking of that order back, using the message you configured. Failed attempts are rate limited, so the form cannot be used to fish for order numbers. An optional title attribute adds a heading, as in `[vanstr_tracking_form title="Track your order"]`.

= Does it support the WooCommerce block checkout? =

Yes. The checkout features (requested delivery date, delivery estimates on shipping methods, per-product shipping estimates) work in both the block checkout and the classic (shortcode) checkout.

= Does it work with HPOS (High-Performance Order Storage)? =

Yes, the plugin is fully compatible with HPOS and with the classic order storage.

= I am migrating from the CodeCanyon "WooCommerce Shipping Tracking" plugin. Do I lose my data? =

No. Your orders keep their tracking: carrier, tracking number and dispatch date are converted the first time each order is loaded, so there is no bulk operation to run. Custom carriers, and the extra shipments and notes if you used them, come across too.

Your settings are migrated as well: the tracking messages (including every language, on a WPML or Polylang site), the order statuses the tracking is shown on, the carriers you had enabled together with your default carrier, and whether the dispatch date starts on today's date. The placeholders are the same in both plugins, so your wording carries over unchanged. Anything that has no equivalent in the new plugin — most of the old options page consisted of workarounds this plugin no longer needs — is simply left behind, and the advanced features have their own settings pages, which you fill in yourself.

The migration never overwrites anything you have already configured here. It does, however, clear the old plugin's data as it converts each piece — the custom companies once they have been imported, and each order's old tracking fields once that order has been converted — because that is how it knows not to run twice. Your messages and the order-status setting are left untouched.

So nothing is lost, but going back to the old plugin is not clean: it would find its custom companies gone and no tracking on the orders you had opened. If you want a way back, take a database backup before you start.

= Will my translations of the old plugin carry over? =

In part. The old plugin translated under its own text domain, `woocommerce-shipping-tracking`, and this one under `vanquish-shipping-tracking-for-woocommerce`, so a translation made for the old plugin — with Loco Translate, or the French one it shipped — does not apply to the new texts as it is. Since 1.5.4 the plugin reuses it for the texts that did not change, among them those your customers see first: "Shipping tracking", "Tracking number", "Dispatch date" and "Tracking link". It reads the old files where Loco Translate and WordPress keep them and never changes them, and a translation of this plugin always comes first. The other texts are new wording and need translating once, on translate.wordpress.org or with Loco Translate on the new text domain. Your own tracking messages are not affected: they are migrated with your settings, in every language.

= Can I add tracking to an order from my own code? =

Yes, with `vanstr_set_tracking()`:

`vanstr_set_tracking( $order_id, '1Z999AA10123456784', 'ups', '2026-09-09' );`

The arguments are the order (an id or a `WC_Order`), the tracking number, the carrier, and an optional dispatch date as `Y-m-d`. For the carrier, use the slug shown in brackets under **Shipping Tracking → Shipping companies**, or the id of one of your own custom companies. A date in any other format is refused rather than stored in a shape the plugin cannot read back, and omitting it leaves whatever the order already had.

Call it any time after `plugins_loaded`, and wrap it in `function_exists( 'vanstr_set_tracking' )` so your code survives the plugin being deactivated. It returns true when the tracking was written, false when WooCommerce is unavailable or the order does not exist. Each call also leaves an order note, so shipments booked by an integration leave the same timestamped trail as the ones entered by hand.

= Can I change the wording of the emails the plugin sends? =

Yes. Every email is a standard WooCommerce email, so you edit it under **WooCommerce → Settings → Emails**, exactly like the ones WooCommerce sends itself: subject, heading, extra content, the enable switch and your store's branding. The plugin adds "Order shipped", "Shipment status update" and "Shipment needs attention (admin)" (the last one goes to you, not the customer, and lets you set the recipient).

The tracking block inside those emails comes from the message you write in **Shipping Tracking → Messages**, where you can use placeholders such as the tracking number, the carrier name, the tracking link and the products carried by that shipment.

On top of that, the two monitoring emails accept placeholders in their **Subject**, **Email heading** and **Additional content** fields: `{order_number}`, `{tracking_number}`, `{carrier}` and `{associated_products}`, plus `{status}` on the status update and `{issue}` on the admin alert. So a subject like `Your {carrier} parcel: {status}` or an extra line saying `This parcel contains: {associated_products}` works without touching any template.

= What happens to my settings if I uninstall the plugin? =

They stay. Custom carriers, messages, enabled carriers and — in the premium version — estimate rules, providers and API keys all survive an uninstall and are still there after a reinstall, and the tracking saved on your orders is never touched. If you do want a clean slate, **Shipping Tracking → Settings** has a "Reset settings" action that clears the configuration on purpose, behind a confirmation. It leaves the tracking on your orders alone.

= Can I translate the texts my customers see? =

The plugin ships translation-ready (POT file included). On top of that, if WPML or Polylang is active, the settings pages show one input per language for all the customer-facing text (messages, labels, estimates), so you can translate them without extra tools.

== Screenshots ==

1. Choose the carriers you ship with, each with its logo, its country and a "Direct link" mark when the link opens the parcel itself; set a default carrier for new orders.
2. The Shipping tracking box on the order screen: carrier, tracking number and dispatch date, with a link to check the parcel. Premium adds more shipments per order, each folded into a row, with a note and the items it carries.
3. What your customer sees on their order page: the carrier's logo and a tracking link. Premium adds the live shipment status as a timeline.
4. Edit the order page and email messages with a live preview beside them, insert placeholders with a click, or start from a ready-made message.
5. Search the catalogue of 1,700+ carriers by name, country or slug, and enable all the results at once.
6. The tracking column in the WooCommerce orders list: status, carrier, tracking number and dispatch date of each shipment.
7. Premium: import tracking from a CSV — drag and drop the file and say how its dates are written.
8. Premium: set a delivery estimate for each shipping method of each shipping zone.
9. Premium: estimated shipping dates and per-method delivery estimates in the classic checkout.
10. Premium: the same estimates in the WooCommerce block checkout.
11. Premium: Quick assign — set the carrier, the date and the customer email once, scan or type the tracking numbers, and see which orders are ready before you save.
12. Send the tracking link to a universal tracking page — Track123 or 17TRACK — for the carriers that have no direct link, or for all of them; the table shows where the link of each of your carriers goes.
13. Premium: the shipment status on your customer's order page with no account, through the 17TRACK widget.

== Changelog ==

= 1.5.7 =
* Fixed: with Advanced Shipment Tracking still active, its tracking was brought in as well and each parcel showed twice. It now comes across once AST is deactivated.
* Fixed: on block themes the tracking form sat at the left edge of the page instead of in the content column, and its Track button had no style.
* Fixed (premium): the estimated shipping date under each product of an order was worked out again every time the order was shown, so an old order promised to ship today. The order now keeps the estimate shown at checkout and stops showing it once that product has its tracking.
* Fixed (premium): with WordPress 7.2 the old addresses of Quick assign, CSV import and the delivery date screens showed "The requested page does not exist" instead of opening their tab.
* Changed: the tracking form now says "That order was not found." when no order matches.
* Carrier catalogue: 9 new carriers (1,736 in all), each with its logo. AxleHire now shows its new name, Jitsu; orders that use it are not affected.

= 1.5.6 =
* New: under Settings → Order screen, a small box names Vanquish Multiple Addresses, which lays out one shipment per address on the order screen. It closes for good with its ×, and does not show once that plugin is active.
* New: after two weeks of use, and once an order has a tracking number, the plugin's own screens ask administrators once for a review on WordPress.org: "Leave a review", "Maybe later" (30 days) or "Don't ask again".
* Carrier catalogue: 3 new carriers (1,727 in all), and 1 more carrier logo.

= 1.5.5 =
* Tested with WordPress 7.2.
* Changed: the admin screens no longer use `jQuery.trim()`, which jQuery 4 removes, so they keep working when WordPress moves to it. Nothing changes on screen.
* Fixed (premium): on shops that do not use High-Performance Order Storage, Quick assign with "Only orders without tracking" and shipment monitoring made WooCommerce log a notice that `meta_query` is not supported. The orders found were already right; the notice is gone.
* Carrier catalogue: 22 new carriers (1,724 in all), and 11 more carrier logos.

= 1.5.4 =
* New: a shop moving from the CodeCanyon "WooCommerce Shipping Tracking" in another language keeps its translation for the texts that did not change — "Shipping tracking", "Tracking number", "Dispatch date", "Tracking link" and a few more — instead of seeing them in English. The old translation files are only read, and a translation of this plugin always comes first.
* Fixed (premium): the names of the monitoring schedules are no longer translated before WordPress is ready, which made it warn when another plugin read the schedules early.

= 1.5.3 =
* Fixed (premium): a tracking sent by ShipStation or through the REST API now fills a parcel prepared in advance — for example one Vanquish Multiple Addresses lays out for each destination — keeping its products, instead of being added as a new shipment next to it. With several prepared parcels they are filled in order.
* Fixed: the first Update of an order with no tracking added the order note "Shipping tracking removed." when a default carrier was set, although nothing had been removed.

= 1.5.2 =
* The plugin's homepage, linked from the Plugins screen, is now its page on vanquishplugins.com.

= 1.5.1 =
* New colours for the plugin icon, which also appears on the screen that asks whether to share usage data.
* Carrier catalogue: 6 new carriers (1,702 in all), and 8 more carrier logos.

= 1.5.0 =
* New: a universal tracking page for the carriers that have no direct link. Under Shipping Tracking → Settings → Tracking link, the links of the carriers that only have a generic page — or of every carrier — can open Track123 or 17TRACK with the tracking number already filled in, in your customer's language. It is off until you choose it, so nothing changes on its own. Your own custom carriers always keep the link you wrote, and a table shows where the link of each of your carriers will go. These are free pages of other companies, with their own brand and, on some pages, ads.
* New (premium): the shipment status without an account. Instead of a provider with an API key you can choose the 17TRACK widget, which shows the steps of each parcel on your customer's order page with nothing to set up. It is 17TRACK's own widget, so it carries its logo, an invitation to its app and an advertising banner; and since the status stays inside it, it does not feed the status emails, the alerts or the statuses of the orders list.
* Changed (premium): in Settings, "Tracking provider" is now "Where the status comes from", and the switch under it reads "Show the shipment status to your customers": it has always been about the order page and the tracking form, never the emails.

= 1.4.0 =
* New: a redesigned Tracking column in the orders list. One compact box per order with two lines per shipment — status and carrier, tracking number and dispatch date — at a fixed width, so it no longer squeezes the other columns; long numbers are shortened and shown in full on hover. The line on top appears only when it adds something ("1 of 2 parcels delivered"), and orders without tracking say "No tracking yet · Add tracking".
* New: the Messages page shows one tab per language instead of one editor under the other, lists every placeholder with what it does, previews the message with one parcel or two at desktop or phone width, and offers three ready-made messages to start from.
* New: in the emails the tracking now sits in a bordered box with space below it; it used to run straight into the text that followed. If you copied the email template into your theme, your copy is used as it is.
* New: the Shipping tracking box of the order screen says how it is saved — with the order, when you click Update — and turns that line into a warning once you change something. "Mark this order as completed" moved to the bottom of the box.
* New (premium): several parcels on the order screen. From the second parcel on, each one folds into a row showing its status, carrier, tracking number, date and products, and opens on click. Products are ticked from a list that shows which parcel already has them, and the box tells you when a product is in no parcel. Removing the first parcel makes the next one the first.
* New (premium): a redesigned Quick assign. Defaults for the whole batch (carrier, dispatch date, customer email), Enter to move to the next row for barcode scanners, a status on every row (ready, incomplete, not changed), a "+" to add a parcel to an order, and a bar at the bottom that says what is about to be saved. Incomplete rows are left out of the save.
* Fixed (premium): a CSV import with notifications on sent two emails for each additional shipment.
* Fixed (premium): saving Quick assign removed the parcels prepared in advance (through `vanstr_prepare_parcels`) from every order on the page.
* Fixed (premium): adding a second parcel in Quick assign with the email switch on sent the first parcel's email again. The email is now about the parcel just added.
* Fixed (premium): on shops that do not use High-Performance Order Storage, the "Only orders without tracking" filter of Quick assign listed every order, and shipment monitoring spent part of each pass on orders with no tracking.
* Carrier catalogue: 5 new carriers (1,696 in all).

= 1.3.1 =
* New (premium): a "Suggest a feature" page in the plugin menu, next to Account. It opens the idea form and shows your license key and purchase email ready to copy, which the form asks for the first time.

= 1.3.0 =
* New: shipment statuses in the orders list. Each shipment in the Tracking column now says whether it has shipped, and orders with several parcels get a summary on top: "Partially shipped · 1 of 3 parcels shipped", "Some products are in no shipment", "Delivered · 3 parcels". Your orders keep their WooCommerce status: no custom statuses that reports, other plugins or a deactivation could trip over.
* New (premium): with shipment monitoring on, each shipment shows what the carrier last reported — in transit, out for delivery, delivered, exception — read from what the monitor already saved, never by calling your provider again. A note is added to the order when its last parcel is delivered.
* Changed (premium): shipment monitoring now runs whenever it is switched on, even with no email selected, so the statuses keep updating. It used to stay idle, on the belief that each check used provider quota: AfterShip, TrackingMore and track123 count a tracking number once, when it is first sent to them, and checking it again is free. The wording on the monitoring settings says so now.

Older versions: see the full changelog at https://plugins.svn.wordpress.org/vanquish-shipping-tracking-for-woocommerce/trunk/changelog.txt
