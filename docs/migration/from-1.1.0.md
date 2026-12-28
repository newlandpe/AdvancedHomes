# Migrating from 1.1.0

Update your files in `plugin_data/AdvancedHomes/languages/` (or delete the `languages/` folder if you have not edited it so it is created again on startup):

- Add `messages.home_updated`.
- Add `forms.overwrite_title`, `forms.overwrite_content`, `forms.overwrite_confirm`, and `forms.overwrite_cancel`.

You can copy them from [`resources/languages`](../../resources/languages).

Optionally add `allow_overwrite` and `confirm_overwrite` to `config.yml` (both default to `true` when omitted; `confirm_overwrite` only applies when `allow_overwrite` is `true`). Existing `config.yml` and `homes.db` files continue to work without changes.
