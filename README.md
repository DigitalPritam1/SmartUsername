<div align="center">

<a href="https://smartusername.com/"><img src=".github/assets/logo-animated.svg" alt="SmartUsername logo" width="128" height="128"></a>

<h1>SmartUsername</h1>

<p><b>Change any WordPress username, including admin, in one click.</b><br>
Rename users in place, then hide every login name from bots.</p>

<p>
<a href="https://wordpress.org/plugins/smartusername/"><img src="https://img.shields.io/wordpress/plugin/v/smartusername?style=flat-square&label=version&color=6B3CFF" alt="Plugin version"></a>
<a href="https://wordpress.org/plugins/smartusername/"><img src="https://img.shields.io/wordpress/plugin/tested/smartusername?style=flat-square&color=1e1b24" alt="Tested up to"></a>
<a href="https://wordpress.org/plugins/smartusername/"><img src="https://img.shields.io/wordpress/plugin/required-php/smartusername?style=flat-square&color=1e1b24" alt="Requires PHP"></a>
<a href="https://wordpress.org/plugins/smartusername/"><img src="https://img.shields.io/wordpress/plugin/installs/smartusername?style=flat-square&color=6B3CFF" alt="Active installs"></a>
<a href="https://wordpress.org/plugins/smartusername/#reviews"><img src="https://img.shields.io/wordpress/plugin/rating/smartusername?style=flat-square&color=F5A300" alt="Rating"></a>
<a href="https://github.com/DigitalPritam1/SmartUsername/releases/latest"><img src="https://img.shields.io/github/v/release/DigitalPritam1/SmartUsername?style=flat-square&color=1e1b24" alt="Latest release"></a>
<a href="LICENSE"><img src="https://img.shields.io/badge/license-GPLv2%2B-1e1b24?style=flat-square" alt="GPLv2 or later"></a>
</p>

<p>
<a href="https://wordpress.org/plugins/smartusername/"><img src="https://img.shields.io/badge/Download-WordPress.org-6B3CFF?style=for-the-badge&logo=wordpress&logoColor=white" alt="Download from WordPress.org"></a>
<a href="https://playground.wordpress.net/?plugin=smartusername&url=/wp-admin/admin.php%3Fpage%3Dsmartusername"><img src="https://img.shields.io/badge/Try_it_live-Playground-1e1b24?style=for-the-badge&logo=wordpress&logoColor=white" alt="Try it live in WordPress Playground"></a>
<a href="https://smartusername.com/"><img src="https://img.shields.io/badge/Website-smartusername.com-F5A300?style=for-the-badge" alt="smartusername.com"></a>
</p>

<p>
<a href="#why-smartusername"><b>Features</b></a>
&nbsp;·&nbsp;
<a href="#screenshots"><b>Screenshots</b></a>
&nbsp;·&nbsp;
<a href="#quick-start"><b>Quick start</b></a>
&nbsp;·&nbsp;
<a href="#for-developers"><b>Developers</b></a>
&nbsp;·&nbsp;
<a href="#free-and-pro"><b>Free and Pro</b></a>
&nbsp;·&nbsp;
<a href="https://smartusername.com/docs/"><b>Docs</b></a>
</p>

</div>

<img src=".github/assets/banner.png" alt="SmartUsername: rename any WordPress username, safely" width="100%">

WordPress does not let you change a username after an account is created, not even `admin`. **SmartUsername** renames the existing account in place, so posts, comments, roles, passwords and user meta stay with the same user. Then it closes the places where WordPress shows login names to visitors, so bots have to guess the username as well as the password.

> **Latest:** 1.5.0, tested up to WordPress 7.2. Free and complete on [WordPress.org](https://wordpress.org/plugins/smartusername/).

## Why SmartUsername

<table>
<tr>
<td width="33%" valign="top">

**Rename in place**<br>
New username, same account. Posts, comments, roles, passwords and user meta stay attached because the user ID never changes.

</td>
<td width="33%" valign="top">

**Exposure check**<br>
One card lists every place visitors can read your login names, with an Exposed or Hidden verdict and a fix for each.

</td>
<td width="33%" valign="top">

**Login name protection**<br>
One switch closes the REST users list, ?author= lookups, the users sitemap, embeds and login hints. Editors keep their tools.

</td>
</tr>
<tr>
<td width="33%" valign="top">

**Trap usernames**<br>
admin and old names you keep become traps. Logins with them are refused and counted. No IP addresses are stored.

</td>
<td width="33%" valign="top">

**Safe author URLs**<br>
New slugs come from the display name, never the login. Old author URLs redirect to the new ones with a 301.

</td>
<td width="33%" valign="top">

**Built for agencies**<br>
Rename log, optional email to the user, self-service for chosen roles, multisite support and WP-CLI.

</td>
</tr>
</table>

## Your username is half your password

A default WordPress install shows login names in six places. SmartUsername checks each one and closes it with one switch.

| Where | What a bot reads | Default | With SmartUsername |
|---|---|---|---|
| REST API users list | `/wp-json/wp/v2/users` | Exposed | **Hidden** |
| Author lookups | `/?author=1` | Exposed | **Hidden** |
| Users sitemap | `/wp-sitemap-users-1.xml` | Exposed | **Hidden** |
| Embeds | oEmbed author data | Exposed | **Hidden** |
| Author URLs | `/author/admin/` | Exposed | **Hidden** |
| Login errors | messages that confirm a username exists | Exposed | **Hidden** |

Check any site from outside with the free [Username Exposure Checker](https://www.digitalpritam.in/tools/wordpress-username-checker/).

## Screenshots

<table>
<tr>
<td width="50%" valign="top"><img src=".github/assets/screenshot-1.png" alt="Rename: Pick a user, type the new name, click once. Posts, roles and password stay the same."><br><b>Rename</b><br><sub>Pick a user, type the new name, click once. Posts, roles and password stay the same.</sub></td>
<td width="50%" valign="top"><img src=".github/assets/screenshot-2.png" alt="Protection, before: Every place a default install shows login names, each with its own fix."><br><b>Protection, before</b><br><sub>Every place a default install shows login names, each with its own fix.</sub></td>
</tr>
<tr>
<td width="50%" valign="top"><img src=".github/assets/screenshot-3.png" alt="Protection, after: One click on "Hide login names now" closes them."><br><b>Protection, after</b><br><sub>One click on "Hide login names now" closes them.</sub></td>
<td width="50%" valign="top"><img src=".github/assets/screenshot-4.png" alt="History: Every username change, with the old and new name, author URL and who made it."><br><b>History</b><br><sub>Every username change, with the old and new name, author URL and who made it.</sub></td>
</tr>
<tr>
<td width="50%" valign="top"><img src=".github/assets/screenshot-5.png" alt="Settings: Optional self-service: chosen roles can change their own username, with a waiting period."><br><b>Settings</b><br><sub>Optional self-service: chosen roles can change their own username, with a waiting period.</sub></td>
<td width="50%" valign="top"><img src=".github/assets/screenshot-6.png" alt="Pro add-on: The optional paid add-on, listed in the sidebar. Nothing in the free plugin is locked."><br><b>Pro add-on</b><br><sub>The optional paid add-on, listed in the sidebar. Nothing in the free plugin is locked.</sub></td>
</tr>
</table>

## Quick start

1. In WordPress, go to **Plugins > Add New**, search for **SmartUsername** and click **Install Now**, then **Activate**. Or download the zip from the [latest release](https://github.com/DigitalPritam1/SmartUsername/releases/latest).
2. Open **SmartUsername > Change Username**, pick the user, type the new name and click **Change username**.
3. Open **Protection** and click **Hide login names now**.

Or [try it in your browser](https://playground.wordpress.net/?plugin=smartusername&url=/wp-admin/admin.php%3Fpage%3Dsmartusername) with WordPress Playground, nothing to install.

## Questions

<details>
<summary><b>How do I change the admin username in WordPress?</b></summary>

Go to SmartUsername > Change Username, pick the admin account, type the new username and click Change username. You are signed out and log in again with the new name or your email. Posts, password and role stay the same. Tick "Block the old username" so every login that still tries admin is refused.

</details>

<details>
<summary><b>What happens to posts, comments and other data?</b></summary>

Nothing. They are linked to the user ID, which does not change.

</details>

<details>
<summary><b>Does the author URL change?</b></summary>

Only if you tick "Also update the author URL slug". The old author URL then redirects to the new one with a 301. If you leave it unticked, public URLs stay exactly as they were.

</details>

<details>
<summary><b>Can users still log in with their email address?</b></summary>

Yes. WordPress accepts the email address on the login screen, and renaming does not change it.

</details>

<details>
<summary><b>Will hiding login names break my site?</b></summary>

Visitors can no longer read the REST API users list, and ?author=1 lookups go to the home page. Logged-in users who can write posts still get the users list, so the block editor works as before. If another plugin needs the public users list, leave the switch off.

</details>

<details>
<summary><b>Does it work on multisite?</b></summary>

Yes, for users who are not network super admins. Activate it on each site where you need it, or network activate it.

</details>

More answers in the [FAQ on WordPress.org](https://wordpress.org/plugins/smartusername/#faq) and the [docs](https://smartusername.com/docs/).

## For developers

* Action `smartusername_username_changed( $user_id, $old_username, $new_username, $change )` fires after each rename.
* Filter `smartusername_log_limit` changes how many log entries are kept (default 50).
* Filter `smartusername_notification_email` changes the email (to, subject, message, headers).
* Filter `smartusername_risky_usernames` changes the list used by the security check.
* WP-CLI: `wp smartusername rename <user> <new-username> [--slug] [--notify]`, `wp smartusername check <user> <new-username>`, `wp smartusername exposure`, `wp smartusername log [--format=<format>]`.

```bash
wp smartusername check admin site-owner
wp smartusername rename admin site-owner --slug --notify
wp smartusername exposure
wp smartusername log --format=json
```

```php
add_action( 'smartusername_username_changed', function ( $user_id, $old, $new, $change ) {
	// Sync the new username to your CRM, audit log or SSO.
}, 10, 4 );
```

## Security

* Only users with the `manage_options` capability (`manage_network_users` on multisite) can rename other users, and only users they are allowed to edit.
* Self-service is off until an administrator turns it on and picks the roles.
* Every form and the live check are protected by nonces.
* Input is validated with `sanitize_user()` in strict mode and `validate_username()`; output is escaped.
* Network super admin usernames are not changed on multisite.

Found a vulnerability? See [SECURITY.md](SECURITY.md).

## Privacy and outside services

SmartUsername does not send any data off your site and does not track anything. The rename log (old and new usernames, author slugs, user IDs and the time) is stored in your own database and is removed when you delete the plugin. The optional notification email is sent by your own site through `wp_mail()` to the renamed user only.

The Exposure check card has a link, "Check from outside with the free Username Exposure Checker". It opens a free tool on digitalpritam.in in a new tab with your site address filled in. Nothing is sent until you click the link. The tool then reads only public pages of your site (such as the REST API users list and author URLs) and shows what it found. The plugin itself never contacts this service. Tool: <https://www.digitalpritam.in/tools/wordpress-username-checker/> Privacy policy: <https://www.digitalpritam.in/privacy-policy/>

## Free and Pro

Every feature above is free, with no limits and no locked screens. [SmartUsername Pro](https://smartusername.com/pro/) is an optional paid add-on for agencies and busy sites.

| | Free | Pro |
|---|:---:|:---:|
| Rename any user in place | ✓ | ✓ |
| Exposure check and login name protection | ✓ | ✓ |
| Trap usernames and attack counter | ✓ | ✓ |
| Author slug fix and 301 redirects | ✓ | ✓ |
| Self-service renames, email notice, WP-CLI | ✓ | ✓ |
| Bulk rename from CSV with preview | | ✓ |
| One-click undo and unlimited history | | ✓ |
| Weekly exposure monitor with email alerts | | ✓ |
| Lockout after repeated trap hits | | ✓ |
| Monthly attack reports and white label | | ✓ |

## Requirements

| | |
|---|---|
| WordPress | 5.3 or later, tested up to 7.2 |
| PHP | 7.0 or later, tested on 7.4 and 8.5 |
| Multisite | Supported (needs `manage_network_users`) |
| Account, API key or cloud | None |

## Development

```bash
git clone https://github.com/DigitalPritam1/SmartUsername.git smartusername
cd smartusername

# A local test site with the plugin mounted (no Docker needed)
npx @wp-playground/cli@latest server --mount=.:/wordpress/wp-content/plugins/smartusername --login --blueprint=.github/dev-blueprint.json
```

- Main file: `smartusername.php`. Plain PHP, JS and CSS, no build step.
- WordPress.org listing images live in `.wordpress-org/`.
- Releases follow the `Stable tag` in `readme.txt`. Each one is published to WordPress.org SVN and tagged here.
- See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md).

## Changelog

What changed in 1.5.0:

* New: plugin name, tags and description now say what it does: change a username, including the admin username.
* New: SmartUsername now has its own admin menu (it used to sit under Users). Old Users > Change Username links redirect to it.
* New: a redesigned, simpler screen in the same style as SmartUsername Pro: a sidebar with Rename, Protection, History and Settings.
* New: the Rename section is one form: user, new name with a live check, one button. Options are folded away.
* New: the Protection section shows how many places reveal login names, with a one-click "Hide login names now" and a fix button next to each problem.
* New: the longer explanations moved to the screen's Help tab.
* Changed: the optional Pro add-on is now listed in the sidebar with a short description of each feature. It can be hidden with one click, and no free feature is locked or limited.
* New: one quiet line asking for a review after a successful rename, on this plugin's own screen only. One click hides it for good.
* No features, settings or data changed. Existing settings carry over as they are.

Full history in [CHANGELOG.md](CHANGELOG.md) and on the [releases page](https://github.com/DigitalPritam1/SmartUsername/releases).

## License

GPLv2 or later. See [LICENSE](LICENSE).

<div align="center">

Made in Pune by [Pritam Sonone](https://www.digitalpritam.in/) · [smartusername.com](https://smartusername.com/) · [WordPress.org profile](https://profiles.wordpress.org/digitalpritam/)

</div>
