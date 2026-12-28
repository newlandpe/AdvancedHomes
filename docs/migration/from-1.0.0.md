# Migrating from 1.0.0

Form translations now live under the top-level `forms:` section in `languages/*.yml` (replacing the duplicate keys and nested `messages.menus:` / `menus:` sections from 1.0.0).

- Update your files in `plugin_data/AdvancedHomes/languages/` from [`resources/languages`](../../resources/languages), or delete the `languages/` folder if you have not edited it so it is created again on startup.

Existing `config.yml` and `homes.db` files continue to work without changes.
