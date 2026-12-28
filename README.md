# AdvancedHomes

[![Build](https://github.com/newlandpe/AdvancedHomes/actions/workflows/build.yml/badge.svg?branch=main)](https://github.com/newlandpe/AdvancedHomes/actions/workflows/build.yml)

AdvancedHomes is a PocketMine-MP plugin that lets players create, manage, and teleport to named homes through forms.

## Features

- **Home Management:** Create homes at your current location, browse saved homes, and delete homes through in-game forms or direct command arguments.
- **Persistent Storage:** Stores home positions in SQLite.
- **Rank-Based Limits:** Set a default home limit and configure higher limits for RankSystem or PurePerms ranks.
- **World Restrictions:** Prevent home creation in configured worlds.
- **Teleport Countdown:** Show a boss bar while a player waits to teleport; cancel the countdown when they disconnect.
- **Localization:** Includes English and Ukrainian translations and selects a language using the player's client locale, with a configurable fallback.

## Commands & Permissions

| Command | Permission | Default | Description |
| --- | --- | --- | --- |
| `/home [name]` | `advancedhomes.command.home` | `true` | Teleport to the named home or open the home selection form. |
| `/sethome [name]` | `advancedhomes.command.sethome` | `true` | Create or overwrite a named home at your current location, or open the creation form. |
| `/delhome [name]` | `advancedhomes.command.delhome` | `true` | Delete the named home or open the home deletion form. |

Home limits use one selected adapter, either RankSystem or PurePerms, and one shared rank-name table in `config.yml`. The selected rank plugin must be installed on the server.

When upgrading an existing installation, add the `home_limits` section shown below; the previous `permissions.default_limit` remains a fallback until then, while old permission-based count entries are no longer used.

## Installation

Install AdvancedHomes on your PocketMine-MP server by following these steps:

1. Download `AdvancedHomes.phar` from the [Build workflow artifacts](https://github.com/newlandpe/AdvancedHomes/actions/workflows/build.yml) or the [Releases page](https://github.com/newlandpe/AdvancedHomes/releases).
2. Place `AdvancedHomes.phar` in your PocketMine-MP server's `plugins/` directory.
3. Start the server. The plugin creates its configuration and locale files in `plugin_data/AdvancedHomes/`.

The required virions (`libasynql`, `libBossBar`, `libLanguage`, and `libFormAPI`) are declared in `.poggit.yml` and included in the built PHAR.

## Configuration

`plugin_data/AdvancedHomes/config.yml`:

```yaml
# Fallback locale used when a player's client locale is unavailable.
language: en_US

database:
  type: sqlite
  sqlite:
    file: homes.db
  worker-limit: 1

home_limits:
  default: 2
  adapter: RankSystem # RankSystem or PurePerms
  inherit: false # Whether configured limits also apply through inherited ranks.
  ranks:
    VIP: 5

banned_worlds:
  - spawn
  - lobby

teleport:
  countdown_seconds: 6

# Allow overwriting an existing home with /sethome.
allow_overwrite: true
# Show a confirmation modal in the /sethome form before overwriting (only applies when allow_overwrite is true).
confirm_overwrite: true
```

Home data is stored in `plugin_data/AdvancedHomes/homes.db`. The database type is SQLite. Set `home_limits.adapter` to the installed rank plugin you want to use. Rank names under `home_limits.ranks` must match that plugin.

When `home_limits.inherit` is enabled, a player's limit also considers configured limits from inherited ranks. This currently applies to PurePerms group inheritance; RankSystem uses the player's highest rank only.

When `allow_overwrite` is enabled, `/sethome <name>` overwrites an existing home immediately, while entering an existing name in the `/sethome` form asks for confirmation unless `confirm_overwrite` is set to `false`.

## Events

AdvancedHomes dispatches custom PocketMine-MP events under the `Newlandpe\AdvancedHomes\event` namespace. All events extend the abstract `HomeEvent` base class, which provides:

- `$event->getPlayer(): Player`
- `$event->getHomeName(): string`

| Event | Cancellable | Extra Methods | Description |
| --- | --- | --- | --- |
| `HomeCreateEvent` | Yes | `getPosition(): Position`, `setPosition(Position): void` | Dispatched before a new home is saved (after world and limit checks). |
| `HomeUpdateEvent` | Yes | `getPosition(): Position`, `setPosition(Position): void` | Dispatched before an existing home is overwritten. |
| `HomeDeleteEvent` | Yes | `getPosition(): Vector3`, `getWorldName(): string` | Dispatched before a home is deleted from the database. |
| `HomeTeleportStartEvent` | Yes | `getDestination(): Position`, `setDestination(Position): void`, `getCountdownSeconds(): int`, `setCountdownSeconds(int): void` | Dispatched before the teleport countdown starts. Setting the countdown to `0` teleports immediately. |
| `HomeTeleportEvent` | Yes | `getDestination(): Position`, `setDestination(Position): void` | Dispatched immediately before the player is teleported to the home. |
| `HomeTeleportCancelEvent` | No | `getReason(): string` | Dispatched when an active teleport countdown is cancelled. |

`HomeTeleportCancelEvent::getReason()` returns one of:

- `HomeTeleportCancelEvent::REASON_QUIT` (`"quit"`) — the player disconnected.
- `HomeTeleportCancelEvent::REASON_CANCELLED` (`"cancelled"`) — cancelled via `TeleportManager::cancelTeleport()` or by cancelling `HomeTeleportEvent`.
- `HomeTeleportCancelEvent::REASON_SHUTDOWN` (`"shutdown"`) — the plugin is disabling.

```php
use Newlandpe\AdvancedHomes\event\HomeCreateEvent;
use Newlandpe\AdvancedHomes\event\HomeTeleportStartEvent;
use pocketmine\event\Listener;

final class MyHomeListener implements Listener {

    public function onHomeCreate(HomeCreateEvent $event) : void {
        if ($event->getHomeName() === "spawn") {
            $event->cancel();
        }
    }

    public function onTeleportStart(HomeTeleportStartEvent $event) : void {
        if ($event->getPlayer()->hasPermission("myplugin.home.instant")) {
            $event->setCountdownSeconds(0);
        }
    }
}
```

## Migration

- [From 1.1.0](docs/migration/from-1.1.0.md)
- [From 1.0.1](docs/migration/from-1.0.1.md)
- [From 1.0.0](docs/migration/from-1.0.0.md)

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). Please note that this is a custom license. See the [LICENSE](LICENSE) file for details.
