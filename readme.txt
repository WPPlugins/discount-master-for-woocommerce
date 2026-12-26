=== Discount Master - Dynamic Pricing, Discount Rules & BOGO for WooCommerce ===
Contributors: precisionwp
Tags: bulk discount, discount rules, dynamic pricing, tiered pricing, quantity discount
Tested up to: 7.2
Requires at least: 5.3
Requires PHP: 7.4
Stable tag: 2.8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: discount-master-for-woocommerce
Domain Path: /languages

Discount rules and scheduled discounts for WooCommerce: percentage, quantity, category and cart discounts, BOGO and buy X get Y, with no coupon codes.

== Description ==

Discount Master adds automatic discount rules and dynamic pricing to WooCommerce, including scheduled discounts, with no coupon codes required. Create a bulk discount, a quantity discount, a category discount or a buy X get Y deal from one rules engine.

**Requires WooCommerce.** This is an extension for WooCommerce, not a standalone plugin. WooCommerce 7.8 or newer must be installed and active. Tested up to WooCommerce 11.2.

- **No custom code**: Quantity discounts, BOGO deals, cart discounts and fixed price lists, all from one rules engine.
- **Full control**: Drag-and-drop rule priority with AND/OR conditions, so overlapping discounts behave exactly as you intend.
- **Matches your ads**: Optionally push discounted prices to your Google, Facebook, Bing, Pinterest, and TikTok product feeds.

**Features**

* **Percentage Discounts**: Offer store-wide percentage discounts or apply them to specific products or categories.
* **Quantity Discounts**: Give a discount once the cart holds a chosen number of items, to encourage larger orders. Tiered price tables, cheaper per item the more a customer buys, are in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).
* **Cart Discounts**: Give a cart discount based on cart total, item quantity, or specific products in the cart.
* **Product Discounts**: Assign a product discount to individual products or variations.
* **Fixed Price Lists**: Set a product's price to a flat amount rather than a discount off it, for price lists where the price is the same whatever the product normally costs. Limit one to logged-in customers if you like.
* **Shipping Discounts**: Give free shipping, or charge one flat rate instead of the calculated cost, on the methods you choose.
* **Discount Limits**: Cap what any rule may take off, and set a floor under the price it may leave, so a generous rule cannot run away with your margin.
* **Category Discounts**: Give a category discount on entire product categories to promote specific collections.
* **Subcategories**: Tick Include subcategories on a rule, and a category you pick also covers the categories filed under it.
* **Max Units Discounted**: Limit a product discount to the first few units of each cart line. The rest are charged the normal price.
* **Rules at a Glance**: The product edit screen lists the rules that apply to that product. The WooCommerce Orders list shows what each order saved.
* **BOGO and Buy X Get Y Deals**: Create "Buy X, Get 1" offers with flexible quantity thresholds, not just strict one-for-one. Tiered BOGO deals, and deals that run across two different products such as "buy 2 shirts, get a pair of jeans at 10% off", are available in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).
* **Logged-in and Guest Pricing**: Give a rule to logged-in customers only, or to guests only. Targeting by user role, specific users, purchase history, and coupon usage is available in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).
* **Scheduled Discounts**: Plan promotions in advance by setting start and end dates for discounts.
* **Exclusion Rules**: Exclude specific products or categories from discount rules as needed.
* **Your Wording in the Cart**: Decide what the discount line under a product says, rule by rule. Hide the "Discount" label or replace it with wording of your own, and take the text beside it from the discount, the rule's title, its description, or anything you type.
* **Product Feed Integration**: Optionally publish your discounted prices to your Google, Facebook, Bing, Pinterest, and TikTok product feeds, so the price in the ad matches the price on your site.

**Highlighted Discount Types**

* **Storewide Percentage Discount**: Implement a universal discount across all products.
*Example*: A 10% discount on all items during a holiday sale.

* **Quantity Discount**: Encourage larger orders with a discount from a chosen quantity up. Tiered quantity tables are in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).
*Example*: Buy 3 or more items for a 10% discount.

* **Cart Total Discount**: Reward customers who reach a certain cart value with a discount.
*Example*: Spend over $200 and receive a 15% discount.

* **Product-Specific Discount**: Apply discounts to particular products to boost their sales.
*Example*: Get a 20% discount on Product X for a limited time.

* **Category Discount**: Offer discounts on entire product categories.
*Example*: All items in the "Winter Collection" category are 25% off.

* **BOGO (Buy X, Get 1) Offers**: Encourage larger purchases with flexible-quantity BOGO deals.
*Example*: Buy 3 T-shirts and get the 4th at 50% off.

* **Role Based Pricing (Pro)**: Provide special pricing for specific user roles, available in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).
*Example*: Wholesale customers receive a 30% discount on all products.

* **First Order Discount (Pro)**: Attract new customers by offering a discount on their first purchase, available in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).
*Example*: New users get a 10% discount on their first order.

== Compatibility ==

Discount Master for WooCommerce integrates seamlessly with WooCommerce and is compatible with various themes and plugins, ensuring a smooth experience for both store administrators and customers.

* **High-Performance Order Storage (HPOS)**: Fully compatible, and declared as such to WooCommerce. All order data is read and written through the WooCommerce order API, so the plugin behaves identically whether your store keeps orders in the legacy post tables or in the high-performance order tables.
* **Cart & Checkout Blocks**: Fully compatible, and declared as such to WooCommerce. Discounts apply, savings are recorded, and the "You saved" and before-discount price rows are shown on both the classic shortcode checkout and the newer block-based cart and checkout. The Mini Cart drawer shows the savings on its subtotal too.
* **[Product Catalog Feed by PixelYourSite](https://www.pixelyoursite.com/plugins/product-catalog-feed-for-woocommerce)**: Optional integration, off by default. Switch it on under Settings > Pricing and your discounted prices are written into every feed it generates, for every provider it supports, in both the free and Pro editions. You choose whether the discount goes into the sale price or the price.
* **[Product Feed Manager for WooCommerce by RexTheme](https://wordpress.org/plugins/best-woocommerce-feed/)**: Optional integration, off by default. Switch it on under Settings > Pricing and your discounted prices are written into the sale price and the current price of every feed it generates, for every merchant it supports, including Google Shopping, Facebook, Bing, and Pinterest.

== Installation ==

**Install WooCommerce First**

* Discount Master is an extension for WooCommerce. Install and activate WooCommerce 7.8 or newer before you start. Without it, Discount Master cannot be activated.

**Download the Plugin**

* Obtain the Discount Master for WooCommerce plugin .zip file from the official website or WordPress plugin repository.

**Upload and Install**

* Navigate to your WordPress dashboard.

* Go to Plugins > Add New > Upload Plugin.

* Choose the downloaded .zip file and click "Install Now."

**Activate the Plugin**

* After installation, click "Activate" to enable Discount Master for WooCommerce on your WooCommerce store.

== Frequently Asked Questions ==

= Can I set up multiple discount rules simultaneously? =

Yes, Discount Master for WooCommerce allows you to create and manage multiple discount rules concurrently, each with its own set of conditions.

= How do I set up tiered pricing or a quantity discount? =

For a quantity discount, add the Cart item quantity condition to a rule (for example 3 or more) and give it a percentage or fixed discount. Tiered price tables with several quantity ranges, each with its own price, are a Pro action called Product tiered discount, in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).

= Can I create buy X get Y (BOGO) offers? =

Yes. BOGO rules let you set how many items the customer buys and what they get, so "buy 3, get the 4th at 50% off" works as well as a classic buy one get one free. Tiered BOGO deals, and buy X get Y deals across two different products, are in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).

= Can I give a cart discount or a wholesale discount? =

Yes. A cart discount can apply when the cart reaches a total, an item quantity, or contains specific products. For a price list, use a fixed price list, which you can limit to logged-in customers. Targeting a rule at a user role such as your wholesale customers is in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/); the free plugin can limit a rule to logged-in customers or to guests.

= Does Discount Master for WooCommerce support discounts for specific user roles? =

Not in the free plugin, which can limit a rule to logged-in customers or to guests. Discounts for chosen user roles, such as wholesalers or premium members, are in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).

= Can I set up a scheduled discount for future dates? =

Yes, you can set a start and end date on each discount rule, so a scheduled discount starts and stops automatically during the period you choose.

= How does Discount Master for WooCommerce handle overlapping discount rules? =

Rules are checked in the order they appear on the Discounts screen, top first. The Priority column shows that order, and you change it by dragging a rule up or down with its Move handle.

By default every matching rule applies, one after the other. If you want a rule to be the last word, tick "Stop processing other rules after this one applies" on it: once it applies, the rules below it are skipped.

= Does a category discount also cover its subcategories? =

Not unless you ask. Tick "Include subcategories" on the General tab of the rule, and products in the categories under your pick are discounted too. Existing rules are unchanged.

= How do I discount only the first few units of a product? =

Set "Max units discounted" on the Actions tab of a product discount rule. Only that many units of each cart line get the discount, and the rest are charged the normal price. Leave it empty for no limit.

= Can I exclude certain products from a discount rule? =

Yes. When an action targets All products, Product categories or Product tags, pick the products to leave out under "Except these products" on the Actions tab. They keep their normal price in the cart, on shop pages and in product feeds, while the rest of the cart still gets the discount. Pick a variable product to leave out all its variations. To leave out a whole category or tag, add a Product categories or Product tags condition set to Exclude.

= Is Discount Master for WooCommerce compatible with High-Performance Order Storage (HPOS)? =

Yes. The plugin declares HPOS compatibility to WooCommerce and handles all order data through the WooCommerce order API, so it works the same way whether your store uses the legacy post tables or the high-performance order tables. You can turn HPOS on under WooCommerce > Settings > Advanced > Features without deactivating the plugin, and no compatibility warning will be shown on that screen.

If you switch an existing store over to HPOS, the savings totals recorded before the switch are moved across to the new order tables automatically, in the background, the next few times you load the WordPress admin.

= Can my discounted prices appear in my Google or Facebook product feed? =

Yes, if you generate your feeds with Product Catalog Feed by PixelYourSite or Product Feed Manager for WooCommerce by RexTheme. Both integrations are off by default. Switch the one you use on under Settings > Pricing, and your discounted prices are written into the feeds it builds, so the price in your listing matches the price on your site. Your feeds do not change until they are next generated.

Only discounts that can be worked out from the product on its own are published: rules based on product, category, tag, or a start and end date. Rules that depend on the cart, the shopper, or the page they arrived from are left out, because there is no cart and no visitor at the moment a feed is built. Rules you have hidden on the single product page are left out too, since that page is where the shopper from the ad lands.

A few things worth knowing:

* Buy-one-get-one and tiered rules are only published when they already apply to a single item.
* A scheduled discount is published as a plain price, without its start and end dates attached, so regenerate your feed when the promotion ends.
* With Product Feed Manager, check that your feed maps a Sale Price attribute. Most of its templates map Regular Price but not Sale Price until you add it.
* Variable products are discounted through the variation the feed prices them from, and grouped products through the cheapest product in the group. Composite and bundled products keep their usual feed price, because their price is added up from the parts they are built from.

= Does the plugin set any cookies? =

One, and only for the "URL & traffic source" conditions. It is a first-party cookie named dmfwc_attribution, written by your own site in the visitor's browser.

Those conditions ask how the shopper reached your store, but a discount is worked out on the cart or checkout page - long after the visit that carried utm_source=facebook. The cookie is what carries that answer forward.

It holds the page the visitor landed on, any campaign parameters in that link (utm_source, gclid, and similar), the site that referred them, and the pages they have visited on your store, each with a timestamp. It holds no name, email address, IP address, or order data. It is never sent to us or to any third party - only your own site reads it. It expires at the end of the attribution window you set under Settings > Attribution, or when the browser closes if you set that window to "browser session only".

It is only set if you actually use the feature. The plugin checks whether any active discount rule uses a URL condition, and if none does, the cookie is never written and the script behind it is never loaded - so a store that does not use these conditions has nothing extra to put in its cookie notice. If you do use them, list it as a first-party marketing cookie.

You can also switch it off outright, whatever your rules say, with a single line in your theme's functions.php:

`add_action( 'wp_enqueue_scripts', function() { wp_dequeue_script( 'dmfwc-attribution' ); }, 20 );`

The URL conditions will then simply never match, and every other discount type carries on working as normal.

= Does the plugin ask me to review it? =

Once. After you have had it installed for two weeks, a notice appears on Discount Master's own dashboard page asking for a WordPress.org review. You can snooze it for another two weeks or dismiss it permanently, and it never appears on any other admin screen.

= Does it work with the Cart and Checkout blocks? =

Yes. Discounts apply, savings are recorded, and the display rows are shown on both the classic shortcode checkout and the block-based cart and checkout. Compatibility with the Cart & Checkout Blocks is declared to WooCommerce.

On the blocks, the "You saved" row appears in the order summary just above the total, the same place it sits on the classic checkout. The crossed-out total and crossed-out subtotal appear as their own rows, labelled "Total before discount" and "Subtotal before discount", rather than being struck through on the total and subtotal lines themselves - the blocks do not allow anything to be added to those two lines.

The Mini Cart drawer shows a savings row under its Subtotal as well. That figure counts your product discounts only, not cart-level ones, because the drawer shows a subtotal and a subtotal never includes cart-level discounts - the full amount appears at the cart and at checkout, where the rest of the totals are worked out.

= Is there a Pro version? =

Yes. [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/) is an add-on that runs alongside the free plugin, using the same rules screen. It adds more discount actions and a much wider set of conditions to build rules from.

**Extra discount actions:** product tiered pricing, tiered "Buy X get 1 at % off", "Buy X get 1 free", percentage, or fixed amount off the shipping cost, applying coupons automatically, and giving free gifts.

**Extra conditions:**

- Product attributes
- Product taxonomy
- Product meta
- Specific users
- User roles
- User email
- User meta
- Total orders made
- Total spent
- First purchase
- Purchased products
- Reviewed products
- Number of reviews
- Coupon applied
- Coupon not applied
- Payment gateway
- Shipping method
- Shipping zone
- Sales flash badges
- Tooltips

= Can I manage the plugin from the command line? =

Yes. With WP-CLI you can do everything the free plugin offers on its screens, for scripts, staging syncs and AI tools.

Rules:

`wp dmfwc rule list --status=active --format=json`
`wp dmfwc rule get 12` (prints the rule as JSON)
`wp dmfwc rule create --file=rule.json`
`wp dmfwc rule update 12 --data='{"dmfwc_post_title":"Spring sale"}'`
`wp dmfwc rule enable 12 15` / `wp dmfwc rule disable 12`
`wp dmfwc rule test 34` (which rules pick up product 34, and why)
`wp dmfwc rule export --file=rules.json`, `wp dmfwc rule import rules.json`
`wp dmfwc schema actions`, `schema conditions`, `schema fields` (what a rule can contain)
`wp dmfwc rule duplicate 12`, `wp dmfwc rule reorder 15 12`, `wp dmfwc rule delete 12 --yes`

Settings:

`wp dmfwc settings list`
`wp dmfwc settings set dmfwc_omnibus_activated 1`
`wp dmfwc settings update --data='{"dmfwc_best_discount_activated":"1"}'`

Rules and settings are checked exactly like a save on the screen, and nothing is saved if a check fails. Run any command with `--help` for its options.

On WordPress 6.9 or later the same actions are also available as WordPress abilities (`dmfwc/list-rules`, `dmfwc/create-rule`, `dmfwc/export-rules` and so on) for AI assistants that use the MCP adapter. They need the Administrator role. The "Use with Claude" box in Settings > Advanced explains how to connect your site to Claude.

= Where can I get support? =

For support, please visit our [support page](https://precisionwp.net/my-account/support/) or contact us through the plugin's support forum.

**Support Resources:**

- [Documentation](https://precisionwp.net/docs/discount-master-for-woocommerce/installing-discount-master-for-woocommerce/)
- [Tutorials](https://precisionwp.net/tutorials/)
- [Support Forum](https://wordpress.org/support/plugin/discount-master-for-woocommerce/)
- [PrecisionWP Website](https://precisionwp.net/)
- [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/)

Unlock all Pro features with Discount Master for WooCommerce Pro.

== Screenshots ==

1. Dashboard
2. Discounts
3. Discounts - Add a discount
4. Discounts - Discount actions
5. Discounts - Discount conditions
6. Discounts - Discount display
7. Settings
8. Tools

== Changelog ==

= 2.8.0 =

* Added: "Except these products": leave chosen products out of an All products, category or tag discount
* Added: Trash for discount rules: Delete moves a rule to the Trash, where you can restore it or delete it permanently
* Added: "You saved" row on the thank-you page and in My Account order view
* Fixed: "Round discounted prices" keeps its ending (such as .99) when the shop shows prices with tax
* Fixed: Money amounts in discount labels follow the shop's tax display
* Fixed: The discount label on a cart line names the right amount when a rule has several rows or quantity tiers
* Fixed: Dashboard "Customer Savings" no longer adds up amounts from different currencies; other currencies are shown on their own line
* Fixed: A rule changed by another plugin, WP-CLI or a sync tool takes effect at once, not after up to 5 minutes

= 2.7.0 =

* Added: Quantity discount table: column headers and a caption for screen readers
* Added: Suggested privacy policy text for the attribution cookie
* Added: Load the front-end CSS and JS only where they are used
* Added: Read the active rules once per page for catalog prices (performance)
* Added: Shipping savings show in the Cart and Checkout blocks
* Added: Delete button on a rule row deletes at once, with no confirmation
* Added: Product picker also finds draft, scheduled and private products
* Added: Discount rules cannot be read by visitors on the front end (security)
* Added: Give the admin AJAX action the dmfwc_ prefix
* Added: Round discounted prices (whole number, round up, .99 or .95 ending)
* Fixed: 'You saved' ignores the tax display when prices are entered with tax and shown without
* Fixed: Rules cannot be reordered while the list is filtered by a search
* Fixed: Quantity discount table ignores the rule's discount cap and price floor
* Fixed: The first item in the menu of Discount Master should say Dashboard
* Fixed: Product picker finds products by part of the SKU
* Fixed: Grouped products show a wrong shop price when a rule applies
* Fixed: The block variation check starts only on pages with the block (performance)
* Fixed: Paid product options are dropped from the price when a rule discounts the line
* Fixed: Backslashes are lost when a rule is saved, duplicated or imported
* Fixed: Cart price hook can crash when there is no shopper session
* Fixed: Omnibus "lowest price in 30 days" history misses price changes nobody viewed
* Fixed: A rule hidden on "Product archive pages" still shows on brand and attribute archive pages
* Fixed: Free gifts count toward the cart subtotal and total that rules check
* Fixed: Cart shows the same price crossed out when a price floor or cap stops a rule
* Fixed: "Spend X more" message names too small an amount when the shop shows prices with tax
* Fixed: The 'You saved' line in order emails ignores the 'You saved' switch
* Fixed: Rules hidden on product pages also lose their price in related products and upsells
* Fixed: Opening a rule in the editor can only load discount rules, not other posts (security)
* Fixed: 'Add 2 more items' message for rules that need more items in the cart
* Fixed: Reset a rule's 'Used X of Y' count from the rules list
* Fixed: Rule description keeps its HTML and line breaks when saved
* Fixed: Product data for Google shows the discounted price
* Fixed: With WOOCS on another currency, the cart Subtotal and Total are no longer converted twice
* Fixed: Cart Subtotal row follows the shop's tax display, like the product lines
* Fixed: A rule with too many selections is refused, not saved half-empty
* Fixed: Bundle price follows the shopper's currency
* Fixed: Rules list shows start and end times exactly as saved
* Fixed: Discounted products keep WooCommerce's price display suffix
* Fixed: Discounted cart line prices follow the shop's tax display setting
* Fixed: Free and flat shipping rules stay on after the rule is switched off or edited
* Fixed: 'Cart page' and 'Checkout page' switches now apply in the Cart and Checkout blocks

= 2.6.0 =

* Fixed: The "lowest price in the last 30 days" history now records a price change when you save the product, even if nobody viewed it
* Added: Include subcategories checkbox on category rules, so a category also covers the categories under it (off by default)
* Added: Max units discounted on product discounts, so only the first units of a cart line get the discount (`dmfwc_discount_max_units`)
* Added: A box on the product edit screen listing the rules that apply to the product
* Added: Discount column in the WooCommerce Orders list
* Added: WordPress abilities for rules, settings and import/export, for AI assistants (WordPress 6.9 or later), with a "Use with Claude" guide in Settings > Advanced
* Improved: The quantity discount table now shows on block theme product pages without the shortcode
* Improved: The quantity discount table follows the shop's tax display setting
* Improved: The "You saved" line in order emails uses the order's currency
* Fixed: The "You saved" line in order emails now follows the "You saved" setting. Turn it on in Settings to keep the line in emails.
* Improved: Discount rows stay on placed orders after the rule is turned off
* Improved: Settings now refuse values of the wrong kind, such as a colour that is not a colour (new `dmfwc_setting_choices` filter)
* Improved: Clearer error when an ability gets rule rows in the wrong layout
* Improved: Old export cleanup also removes Discount Export files without a .csv extension
* Fixed: Related products, upsells and cross sells on a product page now follow the "Product archive pages" display switch, not "Single product pages"
* Fixed: The usage limit could be passed when two orders were placed at the same moment
* Fixed: Rule prices were missing for products loaded by themes through admin-ajax.php (load more, quick view, filters)
* Fixed: Coupons that exclude sale items no longer discount lines a rule already discounted (filter `dmfwc_coupon_excludes_discounted_line`)
* Fixed: The Omnibus "lowest price in the last 30 days" note no longer shows the current price when only product pages are discounted
* Fixed: The quantity discount table now switches variation in the Add to Cart with Options block
* Fixed: Paid product options added by options plugins are no longer dropped from the price when a rule discounts the cart line

= 2.5.0 =

* Added: EU Omnibus "lowest price in the last 30 days" note, including on variable product price ranges
* Added: Bundle price action (any 3 for $10)
* Added: Fixed amounts follow the visitor's currency (WPML and currency switchers)
* Added: Shortcode to place the quantity discount table anywhere
* Added: Discount messages in the Cart and Checkout blocks
* Added: Rules list: usage column and on/off switch
* Added: "Why is my rule not applying?" product check tool
* Added: Sale badge showing the percent saved
* Added: WP-CLI commands for discount rules
* Added: Editor checks for impossible values and for tier rows in tiered pricing rules
* Added: Warning before leaving the discount editor with unsaved changes
* Added: Discounted price range for variable products on shop pages
* Fixed: Only users who can manage WooCommerce can edit or trash discount rules (security)
* Fixed: Rule screens in the WordPress admin menu are no longer reachable outside the plugin
* Fixed: Trashing or restoring a rule from outside the plugin takes effect at once
* Fixed: Bulk actions only act on discount rules (security)
* Fixed: Saving a rule can no longer overwrite a non-rule post (security)
* Fixed: Exported and imported rule files no longer stay public in uploads (security)
* Fixed: A product's sale price is ignored when its sale is not running
* Fixed: A reused order no longer keeps old savings data

= 2.4.0 =

* Added: A usage limit on each discount, so you can stop it after a set number of orders.
* Added: A spend more message that tells shoppers on the cart and checkout how much more to spend to get a discount.
* Added: An option to block coupon codes while a discount applies.
* Added: A Best discount wins setting, so shoppers get the best price when several discounts match instead of the last one.
* Added: The Dashboard now shows an overview of your discounts, the most used ones and anything that needs attention, and the discounts list can be filtered by Active, Scheduled, Expired or Inactive.
* Added: A tiered discount can now count the quantity across every matching line together, or across every size and colour of a product, instead of only the one line.
* Fixed: Reopening a discount could show the wrong maximum discount or minimum price, and saving it kept the wrong number.
* Fixed: Free gifts no longer pick up another discount, and their full value now counts toward what the shopper saved.
* Fixed: With tax on, "You saved" and the crossed out total now match the cart to the cent.
* Fixed: The bulk discount table no longer shows on product pages a discount is switched off for.
* Tweak: The General and Display tabs of a discount, and the Display settings, are tidier, with their fields grouped and indented under the option they belong to.

= 2.3.0 =

* Added: A tier in a "Buy X, get 1 at a discount" rule can now take a set amount off instead of a percentage, so you can offer "Buy 3, get 1 at 5.00 off" without working out what that is as a percentage and redoing it every time a price changes. Each tier carries its own choice, so one rule can mix the two. Rules you already have keep charging exactly what they charge now.
* Added: Product actions now have a Target box, so an action can discount all products, the products you pick, whole product categories, or products carrying chosen tags. A category or tag target covers products you add later, so you no longer have to edit the rule every time your catalogue changes. Rules you already have keep discounting exactly the products they discount now.
* Added: A "Test this rule" panel at the bottom of a discount's Conditions tab. Pick any product and see, condition by condition, whether the rule picks it up, before you save. Conditions that depend on the cart, on the shopper, or on how they arrived are listed but left unanswered, because there is no real cart to read them against, and the panel tells you how many it left out.
* Added: A Priority column in the discounts list, so you can read the running order off the screen instead of counting rows. When two discounts could both apply, the one higher up the list wins.
* Added: A Match choice on the Select products, Product categories and Product tags conditions: any of the things you picked, or all of them. Picking three categories used to mean a product had to be filed under all three at once, which is almost never what anyone means. Rules you already have keep working exactly as they do today, and the field opens on the setting that matches their current behaviour, so nothing changes until you change it yourself.
* Added: A line under any list that has greyed-out "(PRO)" entries in it, saying where those entries come from and linking to the Pro version. Before, a greyed-out entry could not be clicked and there was nothing to click instead.
* Added: A "Set product price to a fixed amount" action. Type one price, pick your products, and they sell at that price whatever they normally cost, which is what a member or wholesale price list needs. Anything already cheaper than the price you typed is left alone, so it can never put a price up.
* Added: A "Flat shipping rate" action. Charge one set amount for shipping instead of the calculated cost, for example 5.00 to anywhere. You can limit it to chosen shipping methods, and any rate that already costs less is left alone. If another rule gives free shipping on the same order, free still wins.
* Added: Maximum discount and minimum price boxes at the top of the Actions tab, for putting a ceiling under a generous rule. Maximum discount is the most the rule may take off, per item for product actions and per cart for cart actions. Minimum price is the lowest it may sell an item for. Both are optional and both start empty, so nothing changes on the rules you already have. Note that leaving a box empty is not the same as typing 0 in it: empty means no limit, and 0 means the rule may take nothing off at all.
* Fixed: Discounts could be created, edited, activated and deleted by anyone allowed to write a post on your site, which on a standard WordPress setup includes Authors and Contributors. Managing discounts now needs the same permission as managing WooCommerce coupons, so administrators and shop managers keep full access and nobody else has it. If you had deliberately given an author or an editor access to the discounts screen, give them the Shop Manager role to keep it.
* Fixed: Picking a variable product in an action discounted nothing, because a cart line holds the size or colour the shopper chose rather than the product itself. Picking the product now covers every one of its variations. If you worked around this by listing the variations one by one, those rules still work as they did.
* Fixed: The category and tag pickers could not show you everything you searched for. A search matching more than ten categories listed the first ten with no way to reach the rest, and on other stores it offered page numbers that came back empty. The page numbers now match what you searched for.
* Fixed: Rules using the Product categories or Product tags condition ignored variable products. A rule limited to a category never fired on them, which is the half you would have noticed, and a rule written to keep a category out never held it back, which is the half that costs money. Both now read the product the shopper is looking at rather than the size or colour they picked. Worth checking any rule that excludes a category, because it will now start excluding variable products the way it always said it did.
* Fixed: Product feed manager integration.
* Fixed: Pagination on the shop, product categories, and other pages using WordPress's page-number links could come out blank. This did not affect discounts, prices, or anything else the plugin controls.
* Fixed: Dragging a rule into a new position while looking at any page other than the first scrambled your rule order. The rules on that page were renumbered starting from 1, colliding with the rules on page 1, which silently changed which discount wins on your products. The same happened while a search was active. Dragging now counts from the right place, and is switched off while you are searching, with a note saying to clear the search first. Worth looking over your rule order if you have ever reordered rules on page two or later.
* Fixed: When a discount refused to save, the only clue was a message in the corner of the screen naming the problem but not where it was, and the save gave up at the first problem it found. Every field is now checked in one go, each problem is written next to the field it belongs to, and the editor takes you to the first one.
* Fixed: A setting the plugin did not recognise was quietly thrown away, and the screen still said everything had been saved. It now tells you which setting was left alone and opens the panel it sits on.
* Fixed: When one rule held two product actions, the cart could name the wrong one. A rule with both "50% off" and "1.00 off" charged the 1.00 off, correctly, but the line said "50% off". Only one product action ever applies to a product, and the cart now names the one that did. Prices are unchanged, only the wording is. If you have a rule with two product actions in it and you meant them to add up, put them in two separate rules instead.
* Tweak: The amount box on an action now says what that action actually wants. It used to say "Discount amount" whichever action you picked, so a percentage action asked for an amount, and "Set product price to a fixed amount" asked for a discount when what it takes is the selling price. It now reads "Discount percentage", "New price" or "Shipping rate" as appropriate, with a line underneath explaining what to type.
* Tweak: Every discount rule is now read by the same code that applies it, instead of by a separate copy that could fall out of step with it. Your existing rules are unchanged and nothing needs re-saving.
* Updated: If you use the Pro add-on, update both plugins together. This version needs Discount Master for WooCommerce Pro 2.3.0 or newer, and if an older one is installed you get a notice on your dashboard saying so. Until you update Pro, rules that use a Pro condition ignore that condition, which can hand a discount to shoppers it was meant to exclude.

= 2.2.0 =

* Added: You can now decide what the "Discount: 10% off" line under a product in the cart actually says, and each rule carries its own wording. On the rule's Display tab you can switch the "Discount" label off and show only the text beside it, or keep the label and replace the word "Discount" with something of your own, such as "Offer" or "You save". You can also choose where that text comes from: the discount itself as before, the rule's title, its description, or any wording you type in. If the source you pick has been left empty, the discount is used instead, so the line is never blank. The same settings follow the line everywhere it already appears: the cart, the checkout, the order confirmation page, your order emails, and the customer's account area. They also cover the discount line in the order totals, so a shopper looking at one email no longer sees two different wordings for the same promotion. Rules you already have are untouched and read exactly as they did before.
* Added: A new "Buy X of one product, get Y of another at % off" deal appears in the discount actions list, for offers like "buy 2 shirts, get a pair of jeans at 10% off". It runs in [Discount Master for WooCommerce Pro](https://precisionwp.net/product/discount-master-for-woocommerce/).
* Fixed: On Windows servers, importing a discounts file always failed with "Specified file failed upload test", whatever file you picked. The plugin was mishandling the location the server had put your uploaded file in, so it went looking for a file that was not there. Import now works on Windows as it does everywhere else.
* Fixed: On some servers, exporting your discounts produced a download link that answered "Forbidden" instead of giving you the file. The export was named after your site's date and time settings, which on a default setup puts a colon and a comma into the file name, and some servers refuse to serve a file named that way. Export files now get a plain, safe name. Two exports made in the same minute also used to overwrite each other, so the second one replaced the first. They are now kept separately.
* Fixed: Importing a discounts file brought the rules back in a mangled state. Switches you had turned off came back on, the notes box read "Array" instead of what you wrote, and the quantity rows of a bulk or tiered rule, along with the rules of a buy one get one deal, were lost entirely. Exported files now record each setting exactly as the rule holds it, so an import gives you back the rule you exported. Files you exported with an earlier version still import, but they were written without those quantity and buy one get one rows in them, so export again from this version if you want a file you can rely on.
* Fixed: Three switches on a discount's Display tab always came back switched on when you reopened the rule, no matter what you had saved: "Show Bulk Discount Table", "Show discount action as cart item meta" and "Show discount action as order meta". Saving the rule from that screen then turned them back on for real, so a switch you had deliberately turned off could not be made to stay off. They now reopen the way you left them. Worth looking over any rule where you had turned one of these off, because it may have been switched back on since without you knowing.
* Updated: Clearer plugin name. Same plugin, same settings, nothing to do.
* Updated: Translations template.

= 2.1.0 =

* Added: Optional integration with Product Catalog Feed by PixelYourSite. Switch it on under Settings > Pricing and your discounted prices are written into every feed it generates, for every provider it supports, so a shopper sees the same price in your Google, Facebook, Pinterest, or TikTok listing as they do on your site. Nothing needs remapping in the feed itself. You can choose where the discounted price goes: the sale price, which is the usual choice and gives you the crossed out price in Google and Facebook, or the price, which shows the discounted figure as the only price with no sale badge. A product you discount is also sent with no sale dates on it, so an old or upcoming sale schedule left on the product cannot knock your discounted price back out of the feed. If you also run WooCommerce Dynamic Pricing & Discounts, Discount Master leaves your feeds to that plugin, because Product Catalog Feed already prices them through it and using both would put a price in your feed that has been discounted twice over. You get a note in Discount Master when that happens, so you can pick which of the two prices your feeds. Off by default, and your feeds only change when they are next generated. Only rules that can be worked out from the product on its own are included: rules that depend on the cart, the visitor, or the page they arrived from are left out, as are rules hidden on the single product page.
* Added: Optional integration with Product Feed Manager for WooCommerce by RexTheme. Switch it on under Settings > Pricing and your discounted prices are written into the sale price and the current price of every feed it generates, for every merchant it supports, including Google Shopping, Facebook, Bing, and Pinterest. The regular price is left alone, so your feed still shows what the product costs without the discount. Check your feed includes a Sale Price attribute - Product Feed Manager only writes out the attributes you have mapped, and most of its templates map Regular Price but not Sale Price until you add it. You also get three new options in the feed's attribute list, under a Discount Master heading: Price, Price Include Tax, and Price Exclude Tax. Pick one of those when your channel has no sale price of its own, or when you want the discounted figure somewhere else in the feed. Off by default, and your feeds only change when they are next generated. The same rules apply as for Product Catalog Feed: only discounts that can be worked out from the product on its own are included. Variable products are discounted through the variation the feed prices them from - the default one, or the cheapest where no default is set - and grouped products through the cheapest product in the group. Composite and bundled products are left at their usual feed price, because their price is added up from the parts they are built from rather than taken from any one product.
* Added: The Mini Cart drawer now shows a savings row under its Subtotal. It counts your product discounts only, because a subtotal never includes cart-level discounts and quoting the full figure there would not add up against the number beside it. The full figure still appears at the cart and at checkout.
* Added: Saving a new discount while the "Activate discount" switch is off now asks you to confirm first, so a rule cannot be filed away inactive by accident and quietly never run. You get three choices: activate it and save, save it as inactive, or go back to editing. The reminder only appears when you create a discount, never when you edit one, so a rule you are deliberately keeping switched off can be saved again without being asked every time.
* Fixed: A discount set to apply only in the "Locations not covered by your other zones" shipping zone was saved without that restriction, so it applied in every zone instead. The zone is now kept, and a rule aimed at it applies only there. Worth checking any rule you set up that way: it will now hold back where it used to give the discount away.
* Fixed: The "You saved", crossed-out total and crossed-out subtotal rows now appear on the block-based cart and checkout. They previously only showed on the classic shortcode cart and checkout, so a store using the newer blocks got the discounted price with nothing to explain it. Discounts themselves always applied correctly on both. On the blocks the two crossed-out figures are shown as their own rows, "Total before discount" and "Subtotal before discount", because the blocks do not allow anything to be added to the total and subtotal lines themselves.
* Fixed: If a discount's settings failed to load when you opened it for editing, the error arrived as a browser popup that froze the page until you clicked it away. It now appears as a notification in the corner of the screen, matching every other message in the plugin.

Earlier releases are listed in changelog.txt, included with the plugin.

== Upgrade Notice ==

= 2.6.0 =
A coupon set to exclude sale items now skips cart lines that a discount rule has already discounted. Check your coupons if you relied on the old behavior.

= 2.3.0 =
Managing discounts now needs the same permission as WooCommerce coupons: Authors and Contributors lose access. Category and tag rules now correctly cover variable products. Page 2+ drag-reordering no longer scrambles rule order. Using Pro? Update it to 2.3.0 too, or Pro conditions are ignored.

= 2.2.0 =
Three switches on a discount's Display tab could not be kept switched off, so they may have been turned back on without you knowing: Show Bulk Discount Table, Show discount action as cart item meta, and Show discount action as order meta.

= 2.1.0 =
A discount limited to the "Locations not covered by your other zones" shipping zone used to apply in every zone. It now applies only where you set it, so check any rule you set up that way.
