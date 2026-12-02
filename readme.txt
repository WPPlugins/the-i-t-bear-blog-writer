=== The I.T. Bear Blog Writer ===
Contributors: theitbear
Tags: frontend, blog, writing, authors, templates
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.10
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Front-end write desk at /write-blog. Pick a template, write, and publish without using wp-admin.

== Description ==

The I.T. Bear Blog Writer adds a **front-end write desk** at `/write-blog` so logged-in editors, authors, and contributors can draft and publish posts without opening `wp-admin`.

Writers pick from structured **blog templates** (`Simple` or `How-to`), fill in clean section boxes, adjust the featured photo focus for desktop and mobile, watch a live preview beside the form, and publish standard WordPress posts that follow your active theme.

= What you get in this WordPress.org copy =

* **Front-end write desk** at `/write-blog` (`noindex, nofollow, noarchive` and excluded from sitemaps)
* **Blog templates** (`Simple` and `How-to`) with **Lock to one** or **Show templates on create**
* **Side-by-side live preview** on desktop and an **Editing / Preview** toggle on mobile
* **Auto-save** drafts (default On, with a toggle on the desk)
* **Featured photo dual focus** (separate desktop and mobile crop focus points) plus five post column layouts
* **Author byline**, categories, and tags while respecting standard WordPress role capabilities (`Administrator`, `Editor`, `Author`, and `Contributor` submit-for-review)
* **Look Match** — samples your active theme’s fonts and colours so the desk and posts stay on-brand
* **Public Blog list page** (simple list with featured thumbnails, categories, tags, blurb, and pagination — never overwrites an existing `/blog` page)

= Bear Blog Writer (Premium) =

Bear Blog Writer is a separate plugin available from The I.T. Bear (Bear Cave). This WordPress.org copy is complete on its own and does not install Premium in place. Open **Go Premium** in the menu to see what the separate Bear Cave plugin adds (invited writer-only logins without `wp-admin`, Editor/Approver queue, Story/Education/Product launch/Custom block templates with Gallery/Video/CTA/FAQ, Custom Look colours and fonts, Schedule wizard, and Blog list Cards/Carousel/Featured layouts + live search).

= Font & Asset Credits =

* **Outfit** typeface (`assets/fonts/outfit-*.woff2`) — Copyright The Outfit Project Authors, licensed under the [SIL Open Font License 1.1](https://openfontlicense.org/) (GPL-compatible).
* Plugin icons and artwork — Copyright The I.T. Bear, licensed under GPLv2 or later.

== External services ==

This WordPress.org plugin does **not** connect to any external API or phone home. All writing, autosaving, template rendering, theme colour/font sampling, and blog listing run locally inside your WordPress site.

The admin screens and the logged-in `/write-blog` desk include a normal link to [The I.T. Bear Blog Writer page](https://www.theitbear.nz/plugins-and-software/bear-blog-writer/). No credit link is added to your public blog posts or visitor-facing pages.

== Installation ==

1. In WordPress, go to **Plugins → Add Plugin**, search for **The I.T. Bear Blog Writer**, and install it — or upload the zip under **Plugins → Add Plugin → Upload Plugin**.
2. Activate **The I.T. Bear Blog Writer**. Ensure **Settings → Permalinks** uses **Post name** (or another non-Plain structure).
3. Open **The I.T. Bear Blog Writer** in the admin menu to view your `/write-blog` desk link, configure your **Blog list** page, or refresh **Look Match** from your active theme.
4. Open **Templates** to lock all new posts to one outline or let writers choose between **Simple** and **How-to**.

== Frequently Asked Questions ==

= How does this help writers without wp-admin experience? =

Many team members write well yet freeze inside the full WordPress dashboard. Giving **writers without wp-admin** maze clutter a single `/write-blog` **front-end write desk** lets them log in, pick a template, see a live preview, and save or publish using their normal WordPress account permissions. (Invited writer-only seats that block `/wp-admin` completely are part of the separate Bear Blog Writer Premium plugin.)

= What blog templates are included? =

Two **blog templates** ship in this free WordPress.org copy: **Simple** (Introduction, two headed sections, and Closing) and **How-to** (Introduction, Steps 1–3, and Closing). Empty sections are automatically omitted when you publish so no stray headings appear. Administrators can lock every new post to one template or let writers choose on create.

= Does this replace the WordPress block editor or existing posts? =

No. Posts created from `/write-blog` are standard WordPress `post` entries rendered by your theme, and `wp-admin` remains available as usual. Activating the plugin never overwrites an existing `/blog` or `/write-blog` page — if a slug is already taken, it creates its page on the next free slug (such as `blog-2`).

= How do WordPress roles and Contributors work on the write desk? =

Standard WordPress capabilities apply. Administrators, Editors, and Authors see **Publish now** and can upload featured photos. Contributors (who do not have `publish_posts` in WordPress) see **Submit for review**, which saves their post as `pending` for an Editor or Administrator to review.

= Does this plugin add a credit link to my public blog posts? =

No. No credit link or badge is added to your published posts or public pages. A small link appears only inside `wp-admin` plugin screens and on the logged-in `/write-blog` desk.

= Is this the same download as Bear Blog Writer on Bear Cave? =

No. This download is **The I.T. Bear Blog Writer** on WordPress.org — a standalone free plugin with zero licence checks or external API calls. **Bear Blog Writer** on Bear Cave is a separate plugin download for sites that want writer-only seats, approval workflows, Custom Look, scheduling, and media/CTA template packs.

== Screenshots ==

1. Front-end write desk at `/write-blog` with template picker, section fields, featured photo focus, and live side-by-side preview.
2. Live preview switching between Desktop and Mobile crop focus on the write desk.
3. Main admin screen: quick links to the write desk and blog page, Look Match sampler, and Blog list settings.
4. Admin Templates screen: Lock to one vs Show templates on create, with live template outline preview.

== Changelog ==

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
