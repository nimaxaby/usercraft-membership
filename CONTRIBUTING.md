# Contributing to UserCraft Membership

Thank you for helping improve UserCraft Membership. Bug reports, feature ideas,
translations and code contributions are all welcome.

## Report a bug or ask for a feature

- Open an [issue](https://github.com/nimaxaby/usercraft-membership/issues/new/choose)
  and pick the bug report or feature request template.
- For help using the plugin, start with the
  [documentation](https://usercraft.org/docs/) or the
  [WordPress.org support forum](https://wordpress.org/support/plugin/usercraft-membership/).
- For a security problem, do not open a public issue. Follow
  [SECURITY.md](SECURITY.md).

Please do not put passwords, licence keys or private member data in an issue.

## Translate the plugin

The interface strings live in
[translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/usercraft-membership/).
You can suggest a translation there without writing any code.

## Work on the code

Requirements: WordPress 6.0 or later, PHP 7.4 or later, and Git.

1. Fork this repository and clone your fork into `wp-content/plugins/usercraft-membership`.
2. Activate **UserCraft Membership** in **Plugins**.
3. Make your change on a branch, for example `fix/registration-email`.
4. Run the checks:

   ```bash
   find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
   for file in assets/js/*.js; do node --check "$file"; done
   ```

5. Test the changed screen or flow in WordPress. Say in the pull request what
   you tested and on which WordPress and PHP versions.

## Pull requests

- Keep one pull request to one change, and explain why the change is needed.
- Follow the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/).
  Escape output, sanitize input, and check capabilities and nonces on every action.
- Do not change the plugin version number; the maintainer bumps it at release time.
- Do not commit `.env` files, API keys, licence keys or member data.
- Translations for new strings go through translate.wordpress.org; keep the
  English source strings readable and use the `usercraft-membership` text domain.

## License

UserCraft Membership is released under the
[GNU General Public License v2.0 or later](LICENSE). By contributing, you agree
that your contribution is released under the same license.
