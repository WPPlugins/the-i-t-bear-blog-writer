=== The I.T. Bear Blog Writer ===
Contributors: theitbear
Tags: frontend, blog, writing, authors, templates
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.14
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An intuitive write desk so your team can easily write, edit, and publish blogs.

== Description ==

The I.T. Bear Blog Writer makes blogging on WordPress simple. Give access to contributors, staff, colleagues, or anyone with a normal WordPress login. They get an intuitive **front-end write desk** that is easy to use: pick a **blog template**, write, edit, and publish (or submit for review). No digging through the WordPress backend. Posts stay normal WordPress posts and follow your theme.

= What you get in this WordPress.org copy =

* An intuitive write desk for **writers without wp-admin** know-how (a simple **front-end write desk**, not the full dashboard)
* Two **blog templates**: **Simple** and **How-to** (lock everyone to one, or let writers choose)
* Live preview beside the form on desktop; Edit / Preview toggle on phone
* Auto-save drafts (on by default; can turn off)
* Featured photo with separate desktop and mobile crop focus, plus layout width choices
* Author name on the post, categories, and tags. Contributors submit for review; Authors and above can publish
* **Look Match** uses your theme's fonts and colours so the desk and posts stay on-brand
* A public Blog list page with thumbnails, categories, tags, short blurbs, and pages

= Premium =

This WordPress.org copy stands alone. Open **Go Premium** in the menu to see what the separate Premium plugin adds, including writer-only logins, an approval queue, extra templates (Story, Education, Product launch, Custom), Custom Look colours and fonts, a schedule wizard, and Blog list cards, carousel, and live search.

= Font & Asset Credits =

* **Outfit** typeface (`assets/fonts/outfit-*.woff2`). Copyright The Outfit Project Authors, licensed under the [SIL Open Font License 1.1](https://openfontlicense.org/) (GPL-compatible).
* Plugin icons and artwork. Copyright The I.T. Bear, licensed under GPLv2 or later.

== External services ==

This WordPress.org plugin does **not** connect to any external API or phone home. All writing, autosaving, template rendering, theme colour/font sampling, and blog listing run locally inside your WordPress site.

The admin screens and the logged-in write desk include a normal link to [The I.T. Bear Blog Writer page](https://www.theitbear.nz/plugins-and-software/bear-blog-writer/). No credit link is added to your public blog posts or visitor-facing pages.

== Installation ==

1. In WordPress, go to **Plugins → Add Plugin**, search for **The I.T. Bear Blog Writer**, and install it, or upload the zip under **Plugins → Add Plugin → Upload Plugin**.
2. Activate **The I.T. Bear Blog Writer**. Ensure **Settings → Permalinks** uses **Post name** (or another non-Plain structure).
3. Open **The I.T. Bear Blog Writer** in the admin menu for the write desk link, Blog list settings, or **Look Match**.
4. Open **Templates** to lock all new posts to one outline or let writers choose between **Simple** and **How-to**.

== Frequently Asked Questions ==

= How does this help writers without wp-admin experience? =

Many people write well but freeze in the full WordPress dashboard. This plugin gives **writers without wp-admin** know-how an intuitive **front-end write desk**: log in, pick a **blog template**, preview as you go, then save, edit, or publish with normal WordPress permissions. Writer-only logins that never open the backend are part of the separate Premium plugin.

= What blog templates are included? =

Two **blog templates** ship in this free WordPress.org copy: **Simple** (Introduction, two headed sections, and Closing) and **How-to** (Introduction, Steps 1–3, and Closing). Empty sections are omitted when you publish. Administrators can lock every new post to one template or let writers choose on create.

= Does this replace the WordPress block editor or existing posts? =

No. Posts from the write desk are standard WordPress posts rendered by your theme. The WordPress dashboard remains available as usual. Activating the plugin never overwrites an existing Blog list or write desk page. If a slug is already taken, it uses the next free slug.

= How do WordPress roles and Contributors work on the write desk? =

Standard WordPress capabilities apply. Administrators, Editors, and Authors see **Publish now** and can upload featured photos. Contributors see **Submit for review**, which saves the post as pending for an Editor or Administrator.

= Does this plugin add a credit link to my public blog posts? =

No. No credit link or badge is added to your published posts or public pages. A small link appears only inside plugin admin screens and on the logged-in write desk.

= Is this the same as the Premium plugin? =

No. This download is the free WordPress.org plugin with zero licence checks or external API calls. The separate Premium plugin adds writer-only logins, approval workflows, Custom Look, scheduling, and extra templates. Open **Go Premium** in the menu for the full list.

== Screenshots ==

1. Intuitive write desk with template picker, section fields, featured photo focus, and live side-by-side preview.
2. Live preview switching between Desktop and Mobile crop focus on the write desk.
3. Main admin screen: quick links to the write desk and blog page, Look Match sampler, and Blog list settings.
4. Admin Templates screen: Lock to one vs Show templates on create, with live template outline preview.

== Changelog ==

= 1.0.14 =
* Dual-load fail-safe: soft boot if Bear Blog Writer (Cave) is already loaded; deactivate this WordPress.org copy when Cave is active.

= 1.0.13 =
* Admin Blog page button updates immediately when the Blog list URL slug is saved (no refresh needed).

= 1.0.12 =
* Post URLs follow the Blog list URL slug (for example /blog/title/). Hard-flush permalinks so routes stay correct when the slug is saved or rules drift.

= 1.0.11 =
* Directory listing copy: simpler, intuitive write / edit / publish language. Premium note lists upgrades without naming Cave.

= 1.0.10 =
* Featured upload: sanitize filename in nonce-checked save/autosave handlers (no separate $_FILES helper that broke Plugin Check).

= 1.0.9 =
* Match blog list keeps the theme background and uses theme/Elementor text colours for readability on dark and light sites.
* Look Match no longer replaces a black theme background with cream; text contrast is fixed instead.
* Samples Elementor kit colours when Elementor is active.

= 1.0.8 =
* Keep Look Match blog list background and text as a pair so titles stay readable on dark themes.

= 1.0.7 =
* Sanitize featured photo upload filenames before WordPress file handling on save and autosave.

= 1.0.6 =
* Standalone WordPress.org architecture: free-only codebase with zero licence checks or stubbed Premium handlers.
* Public posts never display a credit link (credit stays on wp-admin and the logged-in write desk only).
* Capability hardening across all write, autosave, upload, taxonomy, and delete endpoints (`publish_posts`, `edit_posts`, `delete_post`, `upload_files`, `assign_categories`, `assign_post_tags`).
* Safer page handling: page checks run on activation and admin only, never overwriting existing pages or user edits.
* Consistent `TIBBW_` / `tibbw_` prefixes across all PHP classes, constants, shortcodes (`[tibbw_write_desk]`, `[tibbw_blog_list]`), options, meta, handles, and localized scripts; admin styles load on plugin screens only.
* Restored desktop and mobile featured photo focus controls on the free write desk, hardened local `@font-face` inline CSS, and added SIL OFL 1.1 font credit.

= 1.0.0 =
* Initial WordPress.org release of The I.T. Bear Blog Writer.

== Upgrade Notice ==

= 1.0.14 =
Stops a white screen if Cave and this plugin are both active (Cave stays on).

= 1.0.13 =
Blog page button follows the saved Blog list URL slug without a refresh.

= 1.0.12 =
Post URLs sit under the Blog list slug (same idea as Cave). Includes 1.0.11 listing copy.

= 1.0.11 =
Clearer directory listing copy. Same plugin behaviour as 1.0.10.

= 1.0.10 =
Featured upload sanitization kept in nonce-checked handlers for Plugin Check. Includes 1.0.9 Match list fixes.

= 1.0.9 =
Match blog list stays on the theme background with readable theme/Elementor text. Includes prior upload sanitization.

= 1.0.8 =
Look Match blog list keeps background and text readable on dark themes. Includes 1.0.7 upload filename sanitization.

= 1.0.7 =
Sanitizes featured photo upload filenames before WordPress file handling.

= 1.0.6 =
Clean standalone WordPress.org release with full capability hardening, `tibbw_*` prefix consistency, own-screen-only admin CSS, and restored featured photo focus.
