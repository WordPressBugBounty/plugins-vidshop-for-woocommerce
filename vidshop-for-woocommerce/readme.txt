=== VidShop – Shoppable Videos for WooCommerce ===
Contributors: wpcreatix
Donate link: https://wpcreatix.com/vidshop/
Tags: shoppable videos, product videos, tiktok feed, video gallery, ai video generation
Stable tag: 1.11.0
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shoppable videos for WooCommerce in a TikTok-style video gallery. Shoppers tap a product and buy in the player. Upload videos or make them with AI.

== Description ==

**Shoppable videos for WooCommerce, TikTok-style**

VidShop adds a swipeable product video gallery to your WooCommerce store — like a TikTok feed of your products. Customers swipe through videos, tap a product they like, and check out without leaving the player.

It fits any store that sells visual products: fashion, beauty, electronics, or home décor.

See it on a live store: [Interactive Demo](https://vidshop.wpcreatix.com/?utm_campaign=vidshop-wordpress-org&utm_medium=demo_link&utm_source=WordPress.org)

Want more? [Upgrade to VidShop Pro](https://wpcreatix.com/vidshop/?utm_campaign=vidshop-wordpress-org&utm_medium=upgrade_link&utm_source=WordPress.org#pricing)

## What VidShop does

* Swipe between videos like a social feed, so browsing feels like an app instead of a product grid.
* Buy inside the video. The cart and checkout open right in the player.
* See what's working: views, watch time, likes, and add-to-carts.
* Built for phones first, and it works on desktop with a mouse.
* No code to set up.
* Runs on the WooCommerce products you already have.
* No footage? Make a product video with AI from a product photo.
* Works with AI assistants like Claude over MCP, so you can ask for your analytics or publish a draft from a chat (details below).

## Features

### Video feeds

* Build a feed step by step — pick videos, layout, colors, and shopping behavior — with a live preview that shows exactly what shoppers will see
* Save it and embed it anywhere with one small shortcode: `[vidshop id="123"]`
* Edit a saved feed and every page using it updates — no shortcode changes
* Duplicate feeds, copy shortcodes, and manage everything from one screen
* Layouts: grid, carousel (video slider), inline (TikTok-style feed), and stories

### Frontend

* Swipeable player
* Tappable product hotspots
* View counts and likes
* Cart and checkout inside the player
* Product variations
* Works on phones and desktops

### Products

* Any number of products per video
* Variable products
* Live inventory sync
* One-tap add to cart

### Analytics

* Views, total and unique
* Watch time, average and total
* Likes, total and unique
* Add-to-cart counts
* Product views
* Your top videos and products

### Video management

* Publish, draft, or trash a video
* Upload from the Media Library or link a URL
* Link products to each video
* Bulk actions and quick edit

### AI video generation

Generate shoppable videos with AI when you don't have footage. Pick a WooCommerce product, choose a style, and VidShop builds a short vertical video from its image, then saves it to your library as a draft linked to that product. You review it and publish when it looks right.

* A built-in AI video generator turns a product photo into a short vertical video
* Choose a style template, or let Auto match one to the product
* Set the length and pick background music or silent
* Finished videos save to your library as drafts, linked to the product
* A progress banner tracks renders while you keep working
* Your first video is free with a WPCreatix account; VidShop Pro covers ongoing generation

### Branding

* Colors that match your store
* Responsive layouts
* Works with touch and mouse

## Setup in four steps

**1. Add your video.** Upload it or paste a URL, then set a thumbnail.

**2. Connect products.** Pick the WooCommerce products to link.

**3. Build a video feed.** Choose which videos to show, the layout, and the colors — with a live preview.

**4. Go live.** Paste the feed's shortcode anywhere on your site.

**Example shortcodes:**
```
[vidshop id="123"]
[vsfw-videos videos="all" type="grid" color-schema="#1e40af"]
[vsfw-videos videos="123,456,789" type="carousel" color-schema="#e11d48"]
[vsfw-videos videos="all" type="inline" color-schema="#10b981"]
[vsfw-videos videos="all" type="stories" color-schema="#1e40af" autoplay="yes" loop="yes"]
[vidshop product="current"]
[vidshop product="123"]
```

Product pages can show their videos automatically: turn on "Product page videos" in VidShop > Settings, tag a product in a video, and the video appears under the Add to cart button. It is on for new installs and off for sites that updated from an older version. Each product can change this in its "VidShop videos" box. Use `product="current"` in page builders and block themes that do not run WooCommerce's product page hooks.

## Performance and compatibility

* Lazy loading and caching for speed
* Works with common caching and CDN plugins
* Mobile-first, responsive design
* Clean code with hooks for developers
* Translation-ready

## Works with AI assistants like Claude and Cursor (MCP)

VidShop registers its admin operations with the WordPress Abilities API, which is part of WordPress core since 6.9. Add the free MCP Adapter plugin from the WordPress project and MCP clients that sign in with a WordPress Application Password (Claude Desktop, Claude Code, Cursor) can work with your store's videos in plain English. Verified with Claude Code.

What an AI assistant can do:

* List your videos, with the products attached to each, and open one with its full product details
* Rename a video, swap its thumbnail, publish or unpublish it, and attach products
* Restore a video from the trash
* List your saved video feeds with their shortcodes; rename one, change its status or its display settings
* Read analytics: views, likes, watch time, add-to-carts, top videos and products, site-wide or per feed
* Check the AI connection: plan, credit balance, the credit price per video length, and what is rendering right now
* Read the plugin settings

Try prompts like:

*"Which videos had the most add-to-carts this month?"*
*"Publish the draft video for the blue hoodie and attach the matching hat."*
*"Give me the shortcode for the homepage feed."*

What it deliberately cannot do:

* Trash a video or start an AI render. Trashing destroys, and a render spends credits, so both are off MCP by default. If you want them, you expose them yourself with a few lines of code; the plugin never does it for you.
* Create a video, permanently delete one, empty the trash, create or delete a feed, connect the cloud account or change settings. None of these are offered to agents at all. They stay in wp-admin.
* Act as anyone but an administrator. Every operation checks the administrator capability, and a filter can require more than that, never less.

What you need: WordPress 6.9 or newer, the free [MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin (not bundled with VidShop and not required), and a WordPress Application Password for a dedicated admin user (Users > Profile > Application Passwords). On the same machine, WP-CLI works too. Nothing changes for sites that skip this: on older WordPress, or without the adapter, VidShop runs exactly as before.

## Who it's for

* Fashion and apparel: show clothes moving on a person
* Beauty and cosmetics: before-and-after and how-to-use clips
* Home and décor: products in a real room
* Electronics and tech: features and unboxing
* Lifestyle products: the kind of thing people buy after seeing it used

== Installation ==

**Quick Setup (Recommended)**

1. Install from Plugins > Add New (search "VidShop")
2. Activate and verify WooCommerce is active
3. Configure basic settings (VidShop > Settings)
4. Create your first video via VidShop > Add New

**Manual Installation**

1. Upload the plugin ZIP to `/wp-content/plugins/vidshop-for-woocommerce/`
2. Activate via Plugins menu
3. Configure in VidShop > Settings

== Frequently Asked Questions ==

**Do I need video editing skills?**
No. Upload videos you already have, link products, and publish. Or let the AI generate one from a product photo.

**Can people buy without leaving the video?**
Yes. The cart and checkout open inside the player.

**Is swiping mobile-only?**
Swiping is built for touch, but desktop visitors can navigate with the mouse.

**Does it support variable products?**
Yes. Customers pick variations inside the video.

**Where can I show videos?**
Anywhere shortcodes work: pages, posts, and widgets.

**Will it slow down my site?**
It shouldn't. Videos lazy-load and the assets are kept small.

**Can VidShop create videos for me with AI?**
Yes. Connect a free WPCreatix account, pick a product, and VidShop generates a shoppable video from its image. Your first video is free; VidShop Pro covers ongoing generation.

**Does VidShop work with AI assistants like Claude or Cursor (MCP)?**
Yes, on WordPress 6.9 or newer with the free MCP Adapter plugin from the WordPress project. The assistant can read your videos, feeds and analytics, and edit videos and feeds. Trashing a video and credit-spending AI generation are off by default, and every call needs an administrator Application Password. Without the adapter nothing changes.

== External services ==

VidShop uses two WPCreatix services.

**Usage data and newsletter (opt-in)**: https://connect.wpcreatix.com

Nothing is sent unless you click one of these buttons. Skip sends nothing.

* **Allow** (usage data): your site address, your WordPress, PHP and plugin versions, the plugins and themes you use, and rounded usage counts, plus your name and email for product news, tips and offers. Usage data is sent once a week and when a WPCreatix plugin is activated, updated or removed; your name and email only once. Never your content, customers, orders or passwords.
* **Subscribe** (newsletter): the email you enter, with proof of the signup. Every email has an unsubscribe link.
* **Submit and deactivate** (feedback): the reason you pick, your note, and your email only if you tick the box.

On VidShop's settings page you can see what is sent, turn sharing off, or delete your site's data at any time.

**AI video generation**: https://app.wpcreatix.com

Used only if you connect a WPCreatix account and click "Generate with AI". When you connect: the email you type (for a sign-in code), your site address and name, or your VidShop Pro license key. When you generate: the product you picked (name, short description, category, price, currency and link), its featured image, and the video options you chose.

Terms: https://wpcreatix.com/terms-and-conditions/
Privacy policy: https://wpcreatix.com/privacy-policy/

== Screenshots ==

1. Analytics Dashboard – Gain detailed insights into video performance
2. Video Management – Easily manage and edit videos
3. Video Creation Form – Simple and intuitive video setup
4. Video Feed Builder – Customize your video presentation with a live preview
5. Modern Video Player – Engaging swipe navigation and product integration
6. Interactive Product Shopping – Seamless product browsing
7. Mobile Experience – Optimized for mobile shopping
8. Live Cart & Checkout – Streamlined shopping process

== Changelog ==

= 1.11.0 - Full-Page Video Shop support, security and bug fixes =

* **Security Fix:** Hardened the VidShop admin screens.
* **New:** Support for the new Full-Page Video Shop layout in VidShop Pro.
* **Improved:** Inline and Stories feeds now load only when they come near the screen, so pages load faster.
* **Improved:** The admin screens fit better on phones.
* **Fixed:** After a Pro license expired and was renewed, AI video generation could keep failing with "Authentication required". The site now reconnects on its own, or tells you how to reconnect.
* **Fixed:** On some sites, feeds showed "No videos available" to visitors who were not logged in. Feeds now show their videos to everyone.
* **Fixed:** In the Grid and Carousel layouts, video cards could lose their tall 9:16 shape on wide columns. They now keep it.
* **Fixed:** A feed added to the page after it loaded (for example inside a tab or popup) did not start.
* **Removed:** The limited-time offer card and notice, now that the offer has ended.

= 1.10.1 - Security and bug fixes =

* **Fixed:** In WooCommerce’s new product editor, the browser console showed a warning that the "VidShop videos" script was loaded in the page header and must load in the footer. The script now loads in the footer, so the warning is gone. The VidShop videos section works as before.
* **Security Fix:** Improved code security enforcement in product data handling.
* **Security Fix:** Improved code security enforcement in video stats tracking.
* **Security Fix:** Improved code security enforcement in price settings.
* **Security Fix:** Improved code security enforcement in video data handling.
* **Security Fix:** Improved code security enforcement in shortcode handling.
* **Fixed:** Saving a video with a thumbnail that was deleted from the media library, or that is not an image, failed with a server error. You now get a clear message asking you to choose another image.
* **Fixed:** If a feed's videos could not be loaded, the page showed an error instead of the feed, and a page cache could keep that broken page. The feed now loads empty in that case, and shows again on the next load.
* **Fixed:** On desktop, the product row in the video player could only be moved by touch, so videos with more than two products hid the rest. The row now has arrows on desktop, and moves with a trackpad swipe or a mouse drag. You can turn the arrows off in VidShop > Settings.
* **Fixed:** In the Carousel layout, the next arrow could keep scrolling after the last video was already showing, leaving empty space. It now stops at the last video, on left-to-right and right-to-left sites.
* **Fixed:** In the full-screen player, the Down arrow key moved to the next video only once and then stopped. The Up and Down arrow keys now work on every press.
* **Fixed:** Views and watch time from the last seconds before a shopper left the page were not saved. They are now sent when the shopper leaves the page or switches tabs.
* **Fixed:** Pages with a video feed no longer load the lodash script (about 25 KB), so they load a little faster.
* **Fixed:** The Checkout button in the player's cart opened checkout in a new tab. It now opens in the same tab.
* **Fixed:** After adding, removing or changing the amount of a product in the player, the theme's header cart (or the WooCommerce Mini-Cart block) kept the old count until the page was reloaded. It now updates right away. Themes that open a side cart or an "added to cart" popup now do it when the shopper closes the player, so it no longer opens hidden behind the video.
* **Fixed:** The player showed "Only N left in stock" even when WooCommerce's "Stock display format" was set to never show the amount. It now follows the "Only show when low" and "Never show" choices, for variations too. On the default choice the player looks the same as before.
* **New:** Choose the stock message in the player: VidShop > Settings > Stock message in the player. "Auto" keeps today's look, "Same as WooCommerce" also shows "12 in stock", and "Never show" hides the number.
* **New:** Choose where product links in the videos open: VidShop > Settings > Open product pages in. It starts on "New tab", so nothing changes until you pick "Same tab".

= 1.10.0 - Videos on product pages =

* **New:** Product page videos. Product pages can show the videos a product is tagged in, with no shortcode. Sites that update from an older version start with it off, so nothing changes until you turn it on in VidShop > Settings > Product page videos. New installs start with it on. Choose where they go: under the Add to cart button (the default), under the product images, or inside the product images as the first item. Products with no published video show nothing and load nothing extra. A product page shows up to 8 videos. If a product's description already has a VidShop shortcode or block for that product, the automatic videos stay off so they don't show twice.
* **New:** Product videos can play muted while on screen, or only when tapped. Shoppers who turn off motion on their device always tap to play. Tapping a video opens the VidShop player, where shoppers can swipe through the product's other videos and add to cart.
* **New:** A "VidShop videos" box on the product edit screen. Each product follows the store settings unless you change it there: show or hide its videos, or put them in another place (under "More display options"). You can also pick which videos show and in what order.
* **New:** The "VidShop videos" box also works in WooCommerce's new product editor (WooCommerce > Settings > Advanced > Features). Find it in the General tab under Images: it has the same show and position choices, and you tick the videos to show and drag or use the arrows to order them. It saves with the product's Update button.
* **New:** Show or hide videos on many products at once from the Products list: Bulk edit and Quick edit have a "VidShop videos" choice, and a new Videos column shows what each product page shows.
* **New:** The `[vidshop]` and `[vsfw-videos]` shortcodes take a `product` setting: `product="current"` shows the videos of the product being viewed, and `product="123"` shows a chosen product's videos. Use it with page builders and block themes.
* **New:** A "VidShop product videos" block that shows a product's videos anywhere.
* **New:** A "VidShop video feed" block for the block editor and the Site Editor. Pick one of your saved feeds, or "This product's videos" for product templates. The feed plays right in the editor, and clicks there never touch your cart.
* **New:** A "VidShop video feed" widget for Elementor. Pick one of your saved feeds, or "This product's videos" for single product templates and products you build with Elementor. The feed plays right in the Elementor editor, and the feed's look still comes from the VidShop feed builder. Needs Elementor 3.5 or newer; tested with Elementor 4.4.
* **New:** A "VidShop video feed" module for Divi 5. Pick one of your saved feeds, or "This product's videos" for Theme Builder product templates. The feed plays right in the Visual Builder. Tested with Divi 5.19.
* **New:** Saving VidShop settings, a video feed or a product's VidShop videos now clears your page cache, so shoppers see the change right away. Works with WP Rocket, LiteSpeed Cache, WP-Optimize, W3 Total Cache, WP Super Cache, SiteGround, WP Fastest Cache, Cache Enabler, Breeze, Hummingbird, Nginx Helper, Proxy Cache Purge, WP Engine and Kinsta.
* **Improved:** Video feeds load faster. A page with several feeds now runs about a quarter of the database queries it did, and the Videos and Trash screens in VidShop load quicker too.
* **Fixed:** Some themes made the carousel dots tall bars. The dots now keep their size and shape whatever button styles the theme uses.
* **Fixed:** Cart item names with "&" showed "&#038;" in the cart.
* **Fixed:** On pages built with the Divi Builder plugin, feeds lost their rounded corners, round play buttons and label backgrounds. They now look the same as everywhere else.
* **Fixed:** Arrow keys moved every inline player on the page at once and stopped the page from scrolling. They now move only the player you are using.
* **Fixed:** The cart or product panel now closes when you close the video player.
* **Changed:** Usage data sharing is now a small Opt out / Opt in link on the Plugins screen.
* **Developer:** New filters `vsfw_product_video_ids`, `vsfw_product_videos_data`, `vsfw_product_videos_display`, `vsfw_product_videos_max`, `vsfw_purge_page_cache_enabled` and `vsfw_page_cache_integrations`, and the actions `vsfw_purge_page_cache`, `vsfw_product_videos_saved` and `vsfw_builder_render_init`. See HOOKS.md.

= 1.9.0 - New Pro layouts and video labels =

* **Improved:** The optional usage-data screen.
* **New:** Ready for three new VidShop Pro 1.5.0 features: the Circle Stories layout (round story bubbles like Instagram and TikTok), the Liquid Glass layout (shop right on the video card), and video labels like "Best seller" on any card. The feed builder and the video form show them, and VidShop Pro turns them on.
* **Improved:** The feed builder preview now uses your store's own fonts and styles.
* **Improved:** Switching between the products in a video is instant after the first look. Product details are reused for two minutes, and reloaded after an add to cart so stock stays right.
* **Improved:** The feed builder only shows the options the chosen layout uses.
* **Improved:** If your VidShop Pro is older than a feature, VidShop now says so and asks you to update it, instead of showing an upgrade prompt.
* **Fixed:** Some PRO badges in the feed builder showed as faded plain text. Every PRO badge now looks the same.
* **Fixed:** The Stories Carousel layout grew very large with one or two columns. It now keeps a sensible size at any column count.
* **Fixed:** Some themes add a margin to every image, which pushed product photos out of view in the player, the product details and the cart.
* **Developer:** New hooks let add-ons draw their own layouts, card badges and builder settings. See HOOKS.md.

= 1.8.0 - Usage Data and Newsletter =

* **New:** After you activate VidShop, an optional screen asks whether you want to share usage data with us: your site address, your WordPress, PHP and plugin versions, and the plugins and themes you use. Nothing is sent unless you click Allow. VidShop Pro users don't see this screen. The settings page shows exactly what is sent, lets you turn it off, and deletes your site's data on request.
* **New:** An optional newsletter signup box on VidShop's own pages. It sends nothing unless you click Subscribe.
* **New:** When you deactivate VidShop you can tell us why. "Skip and deactivate" sends nothing.

= 1.7.1 - Feed Builder Preview =

* **Improved:** On the Colors and Shopping steps of the feed builder, the live preview now opens the first video for you. Your accent color and shopping settings mostly show inside the player, so you can see each change as you make it. This applies to the Grid and Carousel layouts; the Stories layouts already show the player on the page.
* **Fixed:** A custom accent color (Pro) showed as the default blue in the feed builder preview. The preview now shows your color, like the live feed does.
* **Fixed:** Adding a product to the cart inside the feed builder preview no longer sends the preview to the checkout page or your custom URL when one of those redirects is set.
* **Changed:** The upgrade and plugin links now open the VidShop page at wpcreatix.com/vidshop/.

= 1.7.0 - AI Agent Access =

* **New:** WordPress Abilities API support — AI agents and MCP clients can now read videos, storefronts and analytics, and update videos and storefronts, gated by manage_options.

= 1.6.1 - Price, Stock & Feed Accuracy =

* **Fixed:** Prices in the video feed now match WooCommerce exactly. Stores that charge tax saw a different amount in the cart, because the feed read the raw product price instead of the one WooCommerce displays.
* **Fixed:** Cart amounts on zero-decimal currencies (Mexican peso set to 0 decimals, yen, won, Chilean peso) were shown 100 times too small.
* **Fixed:** Variable products showed their cheapest variation as an exact price. They now show the full price range, like the shop does.
* **Fixed:** Cart totals follow your "Display prices during cart and checkout" setting.
* **New:** Out-of-stock products are marked in the feed, and the Add to Cart button says so.
* **New:** The quantity selector stops at the stock you actually have, and shows "Only N left in stock".
* **Improved:** A refused add-to-cart now shows WooCommerce's own reason instead of a generic retry message.
* **Fixed:** A video feed built from hand-picked videos showed nothing if a tag filter had been set before switching to "specific videos". Tags narrow your whole library, so they no longer apply to a hand-picked list — matching what the feed builder's own preview already showed.
* **Fixed:** Video and product thumbnails no longer pick up a stray margin from the theme.

= 1.6.0 - Redesigned Dashboard =

* **New:** A completely redesigned admin — new sidebar, new Videos table, and a new Analytics dashboard with charts, a conversion funnel, and per-feed performance.
* **New:** Upload and AI generation now run as guided step-by-step flows, with real upload progress and thumbnail frames picked from your own video.
* **New:** A Trash screen showing what was removed, by whom, and when — restore individually or empty it in one go.
* **New:** Sort your videos and feeds by view count.
* **Improved:** The video list now shows duration, source, author and linked products at a glance, with bulk selection.
* **Improved:** The feed builder's live preview sits in a browser frame showing your own store's address.
* **Improved:** Faster dashboards and feeds — the analytics tables are now indexed, and a page of videos is counted in one query instead of two per video.

= 1.5.1 - Discover More from WPCreatix =

* **New:** A "More from WPCreatix" section that helps you find the other WPCreatix plugins, with one-click install and activate right from the VidShop admin.
* **Improved:** Refreshed the "Generate with AI" dashboard banner, which you can now dismiss.

= 1.5.0 - Video Feeds =

* **New:** Video Feeds — save a video display once and embed it anywhere with a small shortcode like `[vidshop id="123"]`. Edit the feed and every page using it updates. Your existing `[vsfw-videos ...]` shortcodes keep working unchanged.
* **New:** A step-by-step feed builder with a real live preview (desktop, tablet, and mobile) replaces the old shortcode popup. The video picker now shows your library right away — browse and click instead of typing to search.
* **New:** A Video Feeds screen to edit, duplicate, and delete saved feeds, with a proper delete confirmation and one-click shortcode copy.
* **Improved:** After adding to cart, the cart now opens by default (configurable per feed) and the confirmation shows as a toast over the video instead of flashing away with the product panel.

= 1.4.1 - Cleaner Analytics Numbers =

* **Fixed:** Average view time could show raw fractions like "1.99s" on the Analytics Dashboard and the per-video analytics page. Times now display as whole seconds, and the seconds part can no longer round up to "1m 60s".

= 1.4.0 - Clearer AI Failure Messages =

* **New:** When an AI render fails because the photo was rejected on safety grounds, the banner now tells you whether to tweak and retry or use a different photo. A genuine block (every model agreed the image isn't usable) shows a distinct red banner that says so plainly, so you don't burn time retrying the same image.
* **Improved:** The banner reads the typed failure reason straight from the cloud — image-format problems now show the exact thing to fix instead of a generic "couldn't generate" line.
* **Under the hood:** the AI generations table gains two columns (`failure_code`, `failure_reason`) so the typed reason can be stored and shown. Migration is automatic on update.

= 1.3.0 - AI Shoppable Video Generation =

* **New:** Generate shoppable videos with AI — connect a free WPCreatix account (a free video to try) or VidShop Pro for more, pick a product, and VidShop turns its image into a ready-to-sell shoppable video.
* **New:** "Generate with AI" lives right where you create videos — on the Videos screen and as an option on Add New Video — plus a one-click entry point in the product editor.
* **New:** An app-wide progress banner tracks renders in the background and links you straight to each finished video.
* **New:** Finished AI videos are added to your library automatically, linked to the chosen product, and marked as AI-generated.

= 1.2.0 - Ordering, Price Formatting, Display Controls & Extensibility Hooks =

* **New:** Added an extensibility layer: third-party add-ons can register PHP `apply_filters` / `do_action` and JS `@wordpress/hooks` filters to extend admin surfaces, REST responses, and shortcodes without modifying plugin code.
* **New:** JS filters for third-party admin UI extensions: `vsfw.admin.pages`, `vsfw.admin.home.widgets`, `vsfw.admin.pages.videoStats.body`, `vsfw.admin.shortcodeModal.generatedShortcode`, `vsfw.admin.pages.tags.body`, `vsfw.admin.videoForm.tagsSection`, `vsfw.admin.videosList.tagsFilter`.
* **New:** PHP filters and actions on `/vsfw/v1/videos`: `vsfw_video_list_query_params`, `vsfw_video_list_query`, `vsfw_video_response_data`, `vsfw_video_list_response`, `vsfw_video_saved`.
* **New:** PHP filters: `vsfw_video_shortcode_parsed_atts`, `vsfw_tags_filtering_enabled`, `vsfw_admin_localized_data`, `vsfw_frontend_localized_data`.
* **New:** Shortcode generator now supports drag-and-drop reordering for specific videos.
* **New:** `orderby` (date, title, id, random) and `order` (asc, desc) shortcode attributes for "all videos".
* **New:** Show / hide view count and like count, both as toggles in the shortcode generator and as `show-views` / `show-likes` shortcode attributes.
* **New:** Price formatting now mirrors WooCommerce — currency symbol position, thousands/decimal separators and decimal count are honored everywhere VidShop displays a price (product cards, modals, dashboard analytics).
* **New:** Price display settings page (VidShop → Settings) lets you override WooCommerce's defaults just for VidShop, with a one-click "Reset to WooCommerce defaults" button.
* **New:** `tags="..."` / `tags-operator="OR|AND"` shortcode attributes; honored when an add-on plugin enables tag filtering by returning `true` from the `vsfw_tags_filtering_enabled` filter.
* **Improved:** Admin bundle now depends on `wp-hooks` so extensions can register JS filters reliably.
* **Improved:** Settings REST endpoint now correctly persists `null`-friendly defaults.

= 1.1.5 - Security Update =

* **Security:** Added whitelist validation for fields parameter
* **Security:** Added integer sanitization for ids parameter
* **Security:** Implemented prepared statements for all raw SQL queries
* **Security:** Added column name validation in Query Builder

= 1.1.4 - Plugin URI Update =

* **Updated:** Added proper Plugin URI for WordPress.org directory listing

= 1.1.3 - RTL Carousel Navigation Fix & Translations =

* **Fixed:** Carousel navigation arrows now display correctly in RTL (Right-to-Left) languages - Arrow icons are properly mirrored for Arabic, Hebrew, and other RTL languages
* **Improved:** Better RTL support for horizontal and stories carousel layouts
* **New:** Added Arabic (ar) translation - Full plugin translation for Arabic-speaking users
* **New:** Added German (de_DE) translation - Full plugin translation for German-speaking users
* **New:** Added Brazilian Portuguese (pt_BR) translation - Full plugin translation for Brazilian Portuguese-speaking users

= 1.1.2 - WordPress 6.9 Compatibility & Aspect Ratio Fix =

* **New:** WordPress 6.9 compatibility - Fully tested and compatible with the latest WordPress version
* **Fixed:** Videos Aspect Ratio Issue - Videos in grid and carousel layouts now maintain proper 9:16 aspect ratio on all screen sizes, preventing videos from appearing square on large screens
* **Enhanced:** Responsive video sizing - Better video proportions on desktop, tablet, and mobile devices with viewport-aware scaling

= 1.1.1 - Autoplay Fix for Grid and Carousel =

* Fixed: Autoplay sequencing now properly advances to next video when current video ends in grid and carousel layouts

= 1.1.0 - Autoplay, Loop, and Stories Carousel =

* New: Stories Carousel layout (stories-style interactive cards in a horizontal carousel)
* New: Autoplay and Loop options for all layouts (Grid, Carousel, Stories, Inline) - Automatically plays videos in sequence when modal is open, with option to restart from first video after the last ends
* New: Modal-aware video behavior - Videos loop on current video when product/cart modal is open, then resume sequencing when closed
* New: Custom URL redirect option for post-add-to-cart action - Redirect to any custom URL after adding product to cart, supports full URLs and relative paths with real-time validation
* New: Stories exclusive audio - Only one video unmuted at a time for better user experience
* New: Play on Hover for Stories (effective when autoplay="no")
* New: Auto-open product details for grid/carousel layouts - Automatically opens the first product in the video modal when modal is opened
* Improved: Modal interaction handling - Pauses video when modal opens, resumes on modal close
* Improved: Inline Carousel autoplay with sequenced playback and modal-aware looping behavior
* Improved: Modals render via portals with content scaling using --font-scale
* Improved: Product/cart modals in Stories open only for the current video
* Fixed: Video loading and playback consistency across all layouts
* Performance: Lazy-load current/adjacent slides with next-slide peek
* Performance: Optimized event listeners and state management

= 1.0.3 - Enhanced Product Interaction & Button Improvements =

* **New:** Add to Cart Action option - Choose between showing product details modal or opening product page in new tab
* **Fixed:** Button sizing consistency - Improved button appearance across all themes and layouts
* **Fixed:** Cart modal button styling - Enhanced visual consistency for quantity and close buttons
* **Fixed:** Video controls button dimensions - Standardized sizing for better touch interaction
* **Improved:** Product card flexibility - Better control over customer shopping flow
* **Enhanced:** Theme compatibility - Buttons now maintain proper sizing regardless of theme CSS overrides

= 1.0.2 - Major Feature Update & Enhanced UX =

* **New:** Carousel layout - Display videos in a beautiful horizontal scrolling carousel
* **New:** Inline layout (TikTok-style) - Vertical scrolling video feed for social media-like experience
* **New:** Custom color schema support - Full brand customization with unlimited color options
* **New:** Responsive customizations - Advanced responsive controls for different screen sizes
* **New:** Single video analytics - Detailed performance metrics for individual videos
* **New:** Play on hover option - Videos can automatically play when users hover over them
* **Enhanced:** Admin dashboard UX - Improved interface with better navigation and user experience
* **Improved:** Layout flexibility with multiple display options for different use cases
* **Optimized:** Performance improvements for better loading times across all layouts

= 1.0.1 - Enhanced Compatibility & User Experience =

* **Fixed:** Dark mode browser compatibility issues - video controls, navigation, and close buttons now display consistently regardless of browser color scheme
* **Fixed:** Button sizing and padding issues - added protection against theme overrides to ensure consistent button appearance
* **Enhanced:** Admin interface icons for better visual clarity and user experience
* **Improved:** Theme compatibility - components now maintain consistent styling across all WordPress themes

= 1.0.0 - Initial Release =

* Professional video management and seamless WooCommerce integration
* Detailed analytics dashboard with video and product insights
* Interactive frontend video shopping with mobile-first design
* Optimized for performance, security, and ease-of-use

== Upgrade Notice ==

= 1.11.0 =
Security and bug fixes. Please update.

= 1.10.1 =
Security and bug fixes. Please update.

= 1.10.0 =
New: Product page videos. Your product pages do not change until you turn it on in VidShop > Settings > Product page videos.

= 1.8.0 =
Adds an optional usage-data screen and a newsletter box. Nothing is sent unless you agree.

= 1.4.0 =
Clearer messaging when AI rejects a photo on safety grounds — you'll now know at a glance whether to tweak and retry or pick a different image. Schema update runs automatically; safe to upgrade in place.

= 1.0.3 =
Important update with new Add to Cart Action option for better customer flow control and critical button sizing fixes for improved theme compatibility. Recommended upgrade for all users.

= 1.0.2 =
Major update with new carousel and inline (TikTok-style) layouts, enhanced analytics, custom color schemas, and improved admin dashboard UX. Upgrade now for the most comprehensive video commerce experience.

= 1.0.0 =
Launch your WooCommerce store into the future of video commerce. VidShop delivers a premium shoppable video experience that enhances customer engagement and boosts conversions instantly.
