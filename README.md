# UserCraft Membership — WordPress Membership Plugin

[![Version](https://img.shields.io/badge/version-1.2.5-blue.svg)](https://github.com/nimaxaby/usercraft-membership/releases/latest)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-blue.svg)](https://wordpress.org/plugins/usercraft-membership/)
[![PHP](https://img.shields.io/badge/PHP-7.4--8.4-purple.svg)](https://php.net)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-green.svg)](LICENSE)
[![RTL Ready](https://img.shields.io/badge/RTL-Ready-brightgreen.svg)](languages/)
[![12 languages](https://img.shields.io/badge/languages-12-orange.svg)](languages/)

[**English**](README.md) | [**راهنمای فارسی**](README.fa.md)

**UserCraft Membership** is a free, lightweight membership plugin for WordPress:
front-end user registration, member profiles, a searchable member directory,
a unified account area and granular content restriction — all on top of native
WordPress users, roles and metadata, with no extra tables and no page builder.

- **Plugin on WordPress.org:** <https://wordpress.org/plugins/usercraft-membership/>
- **Website, documentation and add-ons:** <https://usercraft.org>
- **Translations:** <https://translate.wordpress.org/projects/wp-plugins/usercraft-membership/>
- **Installable package:** [Releases](https://github.com/nimaxaby/usercraft-membership/releases/latest) — `usercraft-membership-1.2.5.zip`

If you are looking for a WordPress membership plugin that adds user profiles,
a member directory and members-only content without slowing the site down,
this repository is the complete free core. Extended features ship as separate
add-ons from [usercraft.org](https://usercraft.org).

---

## Why UserCraft

- **Native data, no bloat.** Standard `wp_users` and `wp_usermeta` only; no
  duplicate user tables, no external tracking, no telemetry, no remote scripts.
- **Members, not just users.** Dedicated `usercraft_member` and
  `usercraft_pending` roles, per-role permissions and a moderation queue to
  approve, reject or deactivate members.
- **Front-end everything.** Registration, login, profiles, account settings and
  password reset all work from the front end of the site.
- **Multilingual and RTL.** Twelve languages (Persian, English, Arabic, German,
  Spanish, French, Italian, Japanese, Portuguese, Russian, Turkish and Simplified
  Chinese), right-to-left layouts included, delivered as WordPress language packs.
- **Extendable.** A documented hook and shortcode API, plus optional add-ons for
  captcha, ratings, bookmarks, social sign-in, submissions and more.

---

## Features

### Membership and roles

- Custom Member (`usercraft_member`) and Pending (`usercraft_pending`) roles.
- Per-role permissions: directory visibility, upload rights, posting
  permissions and account deletion.
- Admin moderation queue to approve, reject and deactivate members.

### Front-end form builder

- Visual builder for Registration, Login, Profile and Password Reset forms.
- More than 20 field types, live username availability checks and conditional
  logic.
- Honeypot and time-based anti-spam protection.

### Registration flows

- Instant approval, email confirmation with expiring hashed tokens, or manual
  administrator review — your choice per site.

### Member profiles and directory

- Front-end profiles with avatars, cover photos with focal-point selection, an
  about tab and activity tabs.
- Clean `/member/{username}/` profile URLs.
- Searchable member directory with AJAX filtering, keyword search, role filters,
  sorting and grid or list views.

### Account portal

- One front-end area for personal details, password changes, privacy toggles,
  email notifications, data export and account closure.

### Content restriction

- Restrict any post, page, directory, menu item or content block for guests,
  members or specific roles.

### Internationalization

- Complete catalogues in eleven languages besides English, with right-to-left
  layouts where the language asks for one.
- Published through translate.wordpress.org, so WordPress installs and updates
  them as language packs. The language is the one WordPress resolves for the
  request — a multilingual plugin or the site language is all it takes.

---

## Installation

1. In your WordPress dashboard go to **Plugins → Add New** and search for
   **UserCraft Membership**, or upload the plugin zip.
2. Click **Install Now**, then **Activate**.
3. Open **Users → UserCraft** to configure forms, roles and access rules.

The plugin can also be installed manually: copy the plugin folder into
`wp-content/plugins/` and activate it from **Plugins**.

**Requirements:** WordPress 6.0 or later, PHP 7.4 or later (tested up to PHP 8.4).
The plugin has been tested up to WordPress 7.1.

---

## Shortcodes

| Shortcode | What it prints |
|---|---|
| `[usercraft_login]` | Front-end login form. |
| `[usercraft_register]` | Front-end registration form. |
| `[usercraft_profile]` | Front-end user profile. |
| `[usercraft_account]` | Member account settings dashboard. |
| `[usercraft_directory]` | Searchable member directory. |
| `[usercraft_password_reset]` | Password reset request and recovery form. |
| `[usercraft_loggedin]…[/usercraft_loggedin]` | Content visible only to logged-in members. |

Every form is also available as a Gutenberg block.

---

## Optional add-ons

The core is complete and free: no feature is locked, limited or disabled, and it
never checks a licence. The add-ons are separate plugins you install only if you
need them — captcha, online status, bookmarks, ratings and trophies,
verification, social sign-in, social links, front-end submissions, recipe
submissions, Easy Digital Downloads, and support tickets.

Only the **Captcha** add-on (Google reCAPTCHA v2/v3, Cloudflare Turnstile,
hCaptcha) is a paid product, sold separately. Details and downloads:
<https://usercraft.org>.

---

## FAQ

**Does it create new database tables?**
No. Members are ordinary WordPress users; roles, profiles and settings use core
tables and metadata.

**Does it work with a multilingual site?**
Yes. The plugin follows the locale WordPress resolves for the request, ships
twelve catalogues and supports right-to-left layouts.

**Does it send data anywhere?**
No. There is no tracking, no telemetry and no remote script; uploads are
MIME-checked and verification files are kept outside the public uploads folder.

**Where do I report a bug or ask for a feature?**
Open an issue in this repository, or use the support forum on
[WordPress.org](https://wordpress.org/support/plugin/usercraft-membership/).

---

## Contributing and support

- **Found a bug or want a feature?** Open an
  [issue](https://github.com/nimaxaby/usercraft-membership/issues/new/choose);
  the templates ask for the details needed to reproduce it.
- **Need help using the plugin?** Start with the
  [documentation](https://usercraft.org/docs/) or the
  [WordPress.org support forum](https://wordpress.org/support/plugin/usercraft-membership/).
- **Want to improve the plugin?** Read [CONTRIBUTING.md](CONTRIBUTING.md).
  Pull requests are welcome.
- **Found a security problem?** Please follow [SECURITY.md](SECURITY.md) and
  report it privately.
- **Like the plugin?** A
  [review on WordPress.org](https://wordpress.org/support/plugin/usercraft-membership/reviews/#new-post)
  or a star on this repository helps more site owners find it.

---

## License

UserCraft Membership is free software released under the
[GNU General Public License v2.0 or later](LICENSE).

WordPress plugin page: <https://wordpress.org/plugins/usercraft-membership/> ·
Project website: <https://usercraft.org>
