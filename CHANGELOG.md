# Changelog

All notable changes to SmartUsername. Versions follow the plugin's Stable tag and match the [releases](https://github.com/DigitalPritam1/SmartUsername/releases).

## 1.5.0

* New: plugin name, tags and description now say what it does: change a username, including the admin username.
* New: SmartUsername now has its own admin menu (it used to sit under Users). Old Users > Change Username links redirect to it.
* New: a redesigned, simpler screen in the same style as SmartUsername Pro: a sidebar with Rename, Protection, History and Settings.
* New: the Rename section is one form: user, new name with a live check, one button. Options are folded away.
* New: the Protection section shows how many places reveal login names, with a one-click "Hide login names now" and a fix button next to each problem.
* New: the longer explanations moved to the screen's Help tab.
* Changed: the optional Pro add-on is now listed in the sidebar with a short description of each feature. It can be hidden with one click, and no free feature is locked or limited.
* New: one quiet line asking for a review after a successful rename, on this plugin's own screen only. One click hides it for good.
* No features, settings or data changed. Existing settings carry over as they are.

## 1.4.0

* New: refreshed Change Username screen in the SmartUsername brand style, with clearer cards and buttons.
* New: loading feedback on every button while a rename or setting is saved.
* New: Docs link in the Plugins list, and an optional, dismissible card about the SmartUsername Pro add-on on this plugin's own screen only. No features were moved or limited.

## 1.3.0

* New: Exposure check card with a Hidden or Exposed verdict and a fix for each item.
* New: Login name protection switch (REST users list, ?author=N lookups, users sitemap, oEmbed author, one login error message).
* New: optional switch to turn off author archives.
* New: trap usernames and a "Login attacks caught" Dashboard widget. Rename form option to keep the old username as a trap.
* New: "Fix author slugs" button for authors whose public URL shows the login.
* New: link to the free Username Exposure Checker on digitalpritam.in (opens only when clicked).
* New: `wp smartusername exposure` command.
* Changed: a new author slug now comes from the display name, never from the login.

## 1.2.0

* New: security check warns about usernames that login attacks guess first (admin, administrator, root, site name and more), with one-click Rename and a dismiss button.
* New: "Change username" button next to the Username field on Profile and Edit User screens.
* New: optional email to the renamed user with their new username and login link.
* New: optional self-service renames for chosen roles, with a waiting period. Off by default.
* New: WP-CLI commands `wp smartusername rename`, `check` and `log`.
* New: the log shows whether a change was made by an administrator, the user or WP-CLI, and whether the email was sent.
* New: filters `smartusername_notification_email` and `smartusername_risky_usernames`.
* Uninstall also removes the settings and per-user markers.

## 1.1.0

* New: rename any user, not only your own account. Pick the user from a list or use the new "Change username" link on the Users screen.
* New: live availability and validation check while typing (nonce protected).
* New: optional author slug (user_nicename) update, with a 301 redirect from the old author URL.
* New: confirmation step before you rename your own account and get signed out.
* New: log of the latest 50 renames, with a Clear log button. Removed on uninstall.
* New: login screen message after renaming your own account; email login keeps working.
* New: redesigned, accessible admin screen. Assets load on this screen only and the form works without JavaScript.
* New: `smartusername_username_changed` action and `smartusername_log_limit` filter.
* Fix: usernames longer than 60 characters are rejected with a clear error. Before, the change failed silently while a success message was shown.
* Fix: input that is empty after sanitizing (for example only HTML tags) is rejected instead of saving an empty username.
* Fix: characters WordPress core does not allow (such as ! and #) are rejected, using strict sanitize_user and validate_username.
* Fix: success message and sign out only happen when the database row was actually updated.
* Fix: errors are shown as admin notices instead of a blank error page.
* Security: capability checks in every handler; multisite requires manage_network_users.
* Removed unused files.
* Requires WordPress 5.3 or later. Tested up to WordPress 7.1.

## 1.0.0

* Initial release.
