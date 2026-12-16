# Contributing to SmartUsername

Thanks for helping. SmartUsername is a free WordPress plugin, and this repository is the plugin itself.

## Questions and support

Ask usage questions in the [support forum on WordPress.org](https://wordpress.org/support/plugin/smartusername/). Use GitHub issues for confirmed bugs and feature ideas.

## Reporting a bug

Open an issue with your WordPress, PHP and SmartUsername versions, your theme, and what you did, what happened and what you expected. Never paste passwords, keys or private content.

## Pull requests

1. Create a branch from `main`, and keep each pull request to one change.
2. Follow the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/). Escape output, sanitise input, check capabilities and nonces.
3. Keep the WordPress.org rules in mind: no calls to outside services, no tracking, no admin notices outside the plugin's own screens.
4. Test on a clean site with WP_DEBUG on. WordPress Playground is the quickest way:

```bash
npx @wp-playground/cli@latest server --mount=.:/wordpress/wp-content/plugins/smartusername --login --blueprint=.github/dev-blueprint.json
```

By contributing you agree that your work is licensed under GPLv2 or later.
