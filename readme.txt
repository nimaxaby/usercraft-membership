=== UserCraft Membership – User Profiles & Member Directory ===
Contributors: usercraft
Tags: membership, user profiles, member directory, content restriction, user registration
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Membership plugin for WordPress with front-end user registration, profiles, member directory, account management and content restriction.

== Description ==

UserCraft is a membership plugin for WordPress that turns your site into a complete membership and community platform without heavy page builders or separate user tables. Everything integrates natively with standard WordPress users, roles and metadata, so it stays lightweight, fast and compatible with the rest of your stack.

Designed for site owners who want real membership features without bloat, UserCraft gives you front-end registration, customizable profiles, searchable member directories, a unified account portal and granular content restriction. It is lightweight, secure and developer-friendly, with built-in moderation, privacy controls and a modular add-on ecosystem for when you need more.

The front end is designed rather than themed around: one type scale, one radius family, one set of cards, buttons and fields, seven curated palettes each with a designed light and dark side, and a layout that follows the owner's colours instead of hard-coding any of its own.

= Key Features =

* **Native Members & Roles**: Custom Member (`usercraft_member`) and Pending (`usercraft_pending`) roles with per-role permissions for directory visibility, upload rights, posting permissions and account deletion. Includes a built-in admin moderation queue to approve, reject and deactivate members.
* **Visual Front-End Form Builder**: Build Registration, Login, Profile and Password Reset forms visually. Supports 20+ field types, instant username availability checking and conditional logic, so your forms match your community instead of the other way around.
* **Flexible Registration Flows**: Choose auto-approve, email confirmation with expiring hashed tokens, or manual admin review. Built-in honeypot and time-based anti-spam protection keep bots out without frustrating real visitors.
* **Member Profiles**: Front-end profiles with avatars, cover photos with focal-point selection, a bio/about tab, activity tabs and clean `/member/username/` URLs members are proud to share.
* **Account Management**: A single front-end portal where members update personal info, change passwords, toggle privacy, manage email notifications and export or close their account.
* **Searchable Member Directories**: Responsive grid and list views with real-time AJAX filtering, keyword search, role filters and sorting, so visitors find the right member fast.
* **Content Restriction & Access Rules**: Protect posts, pages, directories, menu items or content blocks for guests, members or specific user roles, turning restricted content into a reason to join.
* **Front-End Forms & Shortcodes**: Drop registration, login, profile, account, directory and password reset forms anywhere with shortcodes, plus a Gutenberg block for any form.
* **RTL Ready**: Right-to-left layouts are supported wherever the site language asks for one. Interface strings follow the site language through the WordPress translation system, so a multilingual plugin is all it takes; the plugin has no language setting of its own.
* **Modular Add-on Ecosystem**: Extend the core with free and paid add-ons installed as separate plugins — e-commerce integration, support tickets, SMS, captcha, social sign-in and more — without changing the core.
* **Lightweight & Privacy-Focused**: No external tracking, no telemetry, no remote scripts and no database bloat. Verification files are kept secure outside the public uploads folder, and uploads are MIME-checked.

= Optional add-ons (separate plugins, not part of this one) =

Everything below is a separate plugin you install only if you want it. None of it is required: the features above are the plugin on its own. The core is complete and free, with no feature locked, limited or disabled, and it never checks a licence.

= Free add-ons =

* **Easy Digital Downloads**: Full integration with Easy Digital Downloads: adds Orders, Downloads, Subscriptions and Discounts tabs to the UserCraft account area, showing purchase history, digital downloads, recurring subscriptions and discount coupons.
* **WooCommerce**: Read-only WooCommerce integration: shows orders, digital downloads, addresses, payment methods and subscriptions as tabs in the UserCraft account area without changing WooCommerce behaviour.

= Paid add-ons =

* **Captcha**: Support for Google reCAPTCHA (v2/v3), Cloudflare Turnstile and hCaptcha, with per-form switches and fail-open behaviour on outages.
* **Online Status**: Real-time presence indicator on member profiles and directory cards, with a per-member opt-out.
* **Bookmarks**: Let members save posts and recipes to a private bookmarks tab.
* **Ratings & Trophies**: 5-star ratings for posts and members with gamified achievement badges.
* **Verification**: Blue-check verification request queue, document reviews and held edits.
* **Social Sign-In**: Fast login via Google, Facebook, GitHub and Telegram using your own OAuth credentials.
* **Social Links**: Social profile icons and link badges for all major networks.
* **Front-End Submissions**: Allow members to submit and edit blog posts directly from the front end, with a moderation queue.
* **Recipe Submissions**: Front-end recipe publishing fully compatible with WP Recipe Maker.
* **SMS**: Verifies a member's mobile number with a one-time code on registration and profile forms, and sends account notifications through an Iranian SMS panel (FarazSMS, Kavenegar or SMS.ir).
* **Support & Tickets**: A dedicated ticketing system: members open support tickets from their account, staff reply from the Tickets screen in the dashboard, with categories, priorities, internal notes, secure attachments and email notifications.

The add-ons are separate plugins, downloaded from usercraft.org and installed like any other WordPress plugin. Free add-ons need no licence key and update from usercraft.org like any other plugin. A paid add-on carries its shop's public key, verifies the shop's answer offline, and the key is pasted on the *Add-ons* screen by a site administrator.

Official add-on information and downloads: https://usercraft.org

= Shortcodes =

* `[usercraft_login]` – Front-end login form.
* `[usercraft_register]` – Front-end registration form.
* `[usercraft_profile]` – Front-end user profile.
* `[usercraft_account]` – Member account settings dashboard.
* `[usercraft_directory]` – Searchable member directory.
* `[usercraft_password_reset]` – Password reset request and recovery form.
* `[usercraft_loggedin]`...`[/usercraft_loggedin]` – Content visible only to logged-in members.
* `[usercraft_loggedout]`...`[/usercraft_loggedout]` – Content visible only to logged-out visitors.
* `[usercraft_show_content roles="usercraft_member,editor"]`...`[/usercraft_show_content]` – Restrict by specific roles.
* `[usercraft_search_form]` – Member search input.
* `[usercraft_logout]` – Direct logout link.

== Installation ==

1. In the WordPress Admin go to *Plugins → Add New → Upload Plugin* and upload the plugin's zip file. Installing by hand works too: upload the plugin's folder to your `/wp-content/plugins/` directory.
2. Activate the plugin through the *Plugins* menu in WordPress.
3. UserCraft generates the essential pages (Login, Register, Profile, Account, Directory, Password Reset) with their shortcodes, opens registration so the first test account can be made, and lands you on **UserCraft → Dashboard**, which lists the three steps left: check registration, open your pages, and add them to your menu.
4. Go to **UserCraft → Settings** to choose your registration approval flow, password rules, and color palette.
5. (Optional) Install any modular add-on zips from **UserCraft → Add-ons** or upload them as standard WordPress plugins.

== Frequently Asked Questions ==

= Is UserCraft free? =
Yes. The core plugin is free and complete on its own, with no feature locked or limited and no licence check. The optional add-ons are separate plugins downloaded from usercraft.org. Easy Digital Downloads and WooCommerce are free add-ons; the other add-ons are paid packages sold separately.

= Does UserCraft require a specific WordPress theme? =
No specific theme is required. UserCraft is built for most modern WordPress block and classic themes. All front-end templates can also be overridden inside your child theme (`your-theme/usercraft/`).

= Are member accounts stored in a separate table? =
No. UserCraft uses native WordPress `wp_users` and `wp_usermeta` tables. No redundant database tables are created for users, ensuring maximum compatibility and fast queries.

= Can I customize the fields on registration and profile forms? =
Yes. Under **UserCraft → Forms**, you can edit any form, reorder fields, add custom fields, set required rules and define conditional visibility.

= How does content restriction work? =
You can restrict any post or page from the WordPress block editor sidebar, use shortcodes (`[usercraft_loggedin]`), or set visibility rules on nav menu items under *Appearance → Menus*.

= Does UserCraft support multiple languages and RTL? =
Yes. Right-to-left layouts are supported wherever the site language asks for one, and interface strings follow the site language through the WordPress translation system. The plugin has no language setting of its own.

= What happens to data if I deactivate or delete the plugin? =
Deactivating removes nothing. When deleting the plugin, user accounts and uploads are always preserved. Plugin settings and forms are only wiped if you explicitly enable the "Data removal on uninstall" toggle under *UserCraft → Settings → General*.

= Does the plugin send data to external servers? =
No. UserCraft contains zero tracking or telemetry. It only connects to third parties if you explicitly install and configure one of the separate add-ons: Social Login (Google, Facebook, GitHub, Telegram), the paid Captcha add-on (reCAPTCHA, Turnstile, hCaptcha) or the paid SMS add-on (FarazSMS, Kavenegar, SMS.ir).

== External services ==

UserCraft itself contacts no outside service. Two optional add-ons do, and only after the site owner configures them:

* **Social sign-in** (the *UserCraft — Social sign-in* add-on). Once the owner adds application credentials for Google, Facebook, GitHub or Telegram, a member may sign in with that provider. The provider receives the sign-in request and the callback address, and returns the account id, name, avatar and email address the member allowed it to share. Google: https://policies.google.com/privacy and https://policies.google.com/terms. Facebook: https://www.facebook.com/privacy/policy and https://www.facebook.com/legal/terms. GitHub: https://docs.github.com/site-policy/privacy-policies/github-privacy-statement and https://docs.github.com/site-policy/github-terms/github-terms-of-service. Telegram: https://telegram.org/privacy and https://telegram.org/tos.
* **Captcha** (the *UserCraft — Captcha* add-on, a paid add-on sold separately). Once the owner picks a service and adds its keys, the registration, sign-in, lost-password and submission forms send the visitor's CAPTCHA response token and IP address to that service to be checked. Google reCAPTCHA: https://policies.google.com/privacy and https://policies.google.com/terms. Cloudflare Turnstile: https://www.cloudflare.com/privacypolicy/ and https://www.cloudflare.com/website-terms/. hCaptcha: https://www.hcaptcha.com/privacy and https://www.hcaptcha.com/terms.
* **SMS** (the *UserCraft — SMS* add-on, a paid add-on sold separately). Once the owner saves a panel key, the member's mobile number and the message are sent to the chosen Iranian SMS panel to deliver the verification code and account notifications. FarazSMS: https://farazsms.com. Kavenegar: https://kavenegar.com. SMS.ir: https://sms.ir.

These add-ons are not required, and nothing is sent while they are switched off or left unconfigured.

== Support ==

* Website: https://usercraft.org
* Email: support@usercraft.org
* Documentation and add-ons: https://usercraft.org

== Screenshots ==

1. A member profile in the Indigo palette: cover photo, portrait, details, rating and the About tab.
2. The same profile in dark mode.
3. The member directory with search, role and country filters, sort controls and photo cards.
4. The directory in dark mode, in the Emerald palette.
5. Registration, with the password rules checked as the member types.
6. The account area: details, password, privacy, notifications and account removal.
7. Members in the admin: every account with its role, status and the actions on it.
8. Settings: membership rules, registration approval and the pages the forms use.

== Changelog ==

= 1.2.5 =
* Add-ons are assumed compatible with newer core versions: an add-on now stops only when it declares a higher `Requires Usercraft`, not when it was tested with an earlier release.
* New: the premium licence key panel is translated in all eleven languages.
* Documentation: the readme lists every free and paid add-on and explains how each set updates.

= 1.2.4 =
* New: support add-on email notifications now use the core email templates, so the site owner edits the messages sent to members and staff from the Emails settings tab.
* New: settings tabs for every add-on now carry their own icon in the sidebar.

= 1.2.3 =
* New: the first-run card on the dashboard now builds itself, so the dashboard code stays easier to read and maintain.

= 1.2.2 =
* Activation now lands on the UserCraft dashboard, which lists the three steps that finish a new site: registration, the pages it just made, and the menu they belong in.
* A new install starts with registration open, and the terms box no longer blocks a member until a terms page is chosen, so the first test account can be made without changing a setting. A site that already runs the plugin keeps the switch and the rules it has.
* The register page no longer leaves an administrator at “Registrations are currently closed”: an administrator gets a link to open it.
* An add-on tested with an earlier patch release of the same version keeps running: compatibility is judged on the major and minor numbers, so a patch of the core no longer switches off every add-on on the site.

= 1.2.1 =
* Tested with WordPress 7.2.

= 1.2.0 =
* Redesigned the entire front end around a single design system: one type scale, one radius and elevation family, and one set of cards, buttons, fields, tabs and dialogs across every screen.
* Introduced a new appearance system with seven curated palettes (each with a designed light and dark side), a live preview while editing colours, and full support for inheriting colours from the active theme.
* Replaced all front-end icons with one consistent inline icon set that follows the palette, dark mode and right-to-left layout.
* Redesigned member profiles, the account area and the member directory with quieter chrome, flatter surfaces and a single shared frame for cover, header and content.
* Polished interactions and states: hover, focus rings, empty states, notices, dialogs and loading skeletons.
* Improved accessibility across icons, navigation and directional elements.

= 1.1.2 =
* The `[usercraft_loggedin]`, `[usercraft_loggedout]` and `[usercraft_show_content]` shortcodes return their enclosed content through the same allow-list the templates use, instead of handing back whatever `do_shortcode()` produced.
* The appearance font setting is validated as a font-family list before it reaches the inline stylesheet: a value that is not a comma-separated list of names — anything carrying `;`, braces, parentheses or a backslash — is dropped rather than written into the CSS.

= 1.1.1 =
* The show-password eye now sits on the side opposite the one the password starts from, measured from the field itself rather than the page: on a right-to-left site whose theme forces inputs to left-to-right it no longer covers the dots, and the field keeps room for it on that same side.
* Everything the plugin prints is escaped where it is printed, through one allow-list instead of `phpcs:ignore` comments on individual echoes; `script` is no longer part of it, and the Telegram sign-in widget is built in the footer from a marker rather than passed through the filtered markup.
* The Telegram widget's button settings travel as data attributes, and the social-handle logo list no longer needs a `<script type=\"application/json\">` block.
* Fixed a PHP warning in the member directory search when the directory settings had not been read yet.

= 1.1.0 =
* Every identifier the plugin stores now carries its full `usercraft_` prefix — the two member roles, member and post metadata, form fields, the two post types, AJAX actions and nonces — instead of the two letters `uc_`, which the plugin directory asks a plugin to extend to at least four. Existing sites are carried over on the first request after the update: nothing is overwritten, and members keep their roles, verification flags, covers and bookmarks, while the forms, the directory and the role-restricted posts, menus and settings they already had keep working under the new names.
* Fixed a translation bridge that could exhaust the request's memory: the bridge re-entered itself when it looked a string up in the plugin's own catalogue, which is every string on a site whose language has no catalogue yet.
* Removed the Custom CSS box from the appearance screen. Styling belongs in the Customizer or the site editor, and a plugin that stores arbitrary CSS is what the directory's code rules ask us not to ship.
* The plugin no longer calls `load_plugin_textdomain()`: WordPress loads the language packs the directory delivers. The catalogues in `languages/` are no longer part of the directory package.

= 1.0.4 =
* The text domain is now `usercraft-membership`, the plugin's own slug: the strings in the plugin directory's translation system are the ones this build reads, and the catalogues in `languages/` are found under that name.

= 1.0.3 =
* Add-on updates moved to Dashboard → Updates: WordPress installs them from each add-on's own `Update URI`, with its own backup, maintenance mode and rollback.
* Removed the Add-ons screen's private updater. The core no longer asks a shop for a release, downloads one or unpacks one — nothing on that screen writes to `wp-content`, which is what WordPress.org guideline 8 asks of a plugin in the directory.

= 1.0.2 =
* Add-ons screen: a licence is confirmed before a release is looked up, so a key entered a moment ago is not answered with “this site cannot download it yet”.
* Add-ons screen: an update offer with no download address is remembered for fifteen minutes, not half a day.

= 1.0.1 =
* Add-ons screen: the licence badge says enough; a sentence is shown only when it explains why there is no update.

= 1.0.0 =
* First public release: front-end registration, profiles, member directories, account portal, content restriction and an add-on layer.
