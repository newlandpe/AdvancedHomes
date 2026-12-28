# Migrating from 1.0.1

Update your files in `plugin_data/AdvancedHomes/languages/` (or delete the `languages/` folder if you have not edited it so it is created again on startup):

- Add `messages.home_command_description`, `messages.sethome_command_description`, and `messages.delhome_command_description` (you can copy them from [`resources/languages`](../../resources/languages)).
- Optionally update `messages.home_created` to include `/home %home_name%` and remove the unused `messages.on_enable` key.

Existing `config.yml` and `homes.db` files continue to work without changes.
