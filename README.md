# <img src=".github/logo.png" align="right" width="128" alt="AdvancedHomes logo">AdvancedHomes [![Build](https://github.com/newlandpe/AdvancedHomes/actions/workflows/build.yml/badge.svg?branch=main)](https://github.com/newlandpe/AdvancedHomes/actions/workflows/build.yml)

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

## Form Button Icons

The home list and delete-home forms use configurable SimpleForm button icons. Their defaults point to the shared [`NewLand Plugin Icons`](https://github.com/newlandpe/newland-rp/tree/plugin-icons) resource pack. Add that pack to the server's resource stack so clients can render the icons. Set either value to `""` to hide that form's icons, or use another resource-pack path or an HTTP(S) image URL.

The set-home input form and overwrite confirmation modal do not have image fields for their controls in the Bedrock form schema.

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

# SimpleForm button icons: a resource-pack texture path, an HTTP(S) URL, or "" for no icon.
button-icons:
  home-list: "textures/newland/icons/home"
  delete-home: "textures/newland/icons/trash"
```

Home data is stored in `plugin_data/AdvancedHomes/homes.db`. The database type is SQLite. Set `home_limits.adapter` to the installed rank plugin you want to use. Rank names under `home_limits.ranks` must match that plugin.

When `home_limits.inherit` is enabled, a player's limit also considers configured limits from inherited ranks. This currently applies to PurePerms group inheritance; RankSystem uses the player's highest rank only.

When `allow_overwrite` is enabled, `/sethome <name>` overwrites an existing home immediately, while entering an existing name in the `/sethome` form asks for confirmation unless `confirm_overwrite` is set to `false`.

## Events

AdvancedHomes dispatches custom PocketMine-MP events under the `Newlandpe\AdvancedHomes\event` namespace (all extending the abstract `HomeEvent` base class) so other plugins can react to home management actions, customize teleport countdowns, or restrict creating, updating, deleting, and teleporting to homes.

### HomeCreateEvent

Dispatched after world restriction and home limit checks pass, immediately before a new home is saved to the database. This event is **cancellable** — calling `$event->cancel()` prevents the home from being created.

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getHomeName(): string`
- `$event->getPosition(): pocketmine\world\Position`
- `$event->setPosition(Position $position): void`

```php
use Newlandpe\AdvancedHomes\event\HomeCreateEvent;
use pocketmine\event\Listener;

class MyHomeCreateListener implements Listener {

    /**
     * @param HomeCreateEvent $event
     * @priority NORMAL
     */
    public function onHomeCreate(HomeCreateEvent $event): void {
        $player = $event->getPlayer();
        $homeName = $event->getHomeName();

        if ($homeName === "spawn" && !$player->hasPermission("myplugin.home.spawn")) {
            $event->cancel();
            $player->sendMessage("§cYou are not allowed to name a home 'spawn'.");
        }
    }
}
```

### HomeUpdateEvent

Dispatched after `allow_overwrite` and world restriction checks pass (and after confirmation if triggered from the `/sethome` form), immediately before an existing home's location is overwritten. This event is **cancellable** — calling `$event->cancel()` prevents the overwrite.

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getHomeName(): string`
- `$event->getPosition(): pocketmine\world\Position`
- `$event->setPosition(Position $position): void`

```php
use Newlandpe\AdvancedHomes\event\HomeUpdateEvent;
use pocketmine\event\Listener;

class MyHomeUpdateListener implements Listener {

    /**
     * @param HomeUpdateEvent $event
     * @priority NORMAL
     */
    public function onHomeUpdate(HomeUpdateEvent $event): void {
        $player = $event->getPlayer();
        $position = $event->getPosition();

        $player->getServer()->getLogger()->info(
            "{$player->getName()} updated home {$event->getHomeName()} in {$position->getWorld()->getFolderName()}."
        );
    }
}
```

### HomeDeleteEvent

Dispatched after locating the home, immediately before it is deleted from the database. This event is **cancellable** — calling `$event->cancel()` prevents the home from being deleted.

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getHomeName(): string`
- `$event->getPosition(): pocketmine\math\Vector3`
- `$event->getWorldName(): string`

```php
use Newlandpe\AdvancedHomes\event\HomeDeleteEvent;
use pocketmine\event\Listener;

class MyHomeDeleteListener implements Listener {

    /**
     * @param HomeDeleteEvent $event
     * @priority NORMAL
     */
    public function onHomeDelete(HomeDeleteEvent $event): void {
        $player = $event->getPlayer();
        $homeName = $event->getHomeName();

        if ($homeName === "main") {
            $event->cancel();
            $player->sendMessage("§cYour 'main' home cannot be deleted.");
        }
    }
}
```

### HomeTeleportStartEvent

Dispatched after resolving the destination world, immediately before the teleport countdown starts. This event is **cancellable** — calling `$event->cancel()` prevents the teleport from starting. Setting the countdown to `0` teleports the player immediately without showing a countdown boss bar.

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getHomeName(): string`
- `$event->getDestination(): pocketmine\world\Position`
- `$event->setDestination(Position $destination): void`
- `$event->getCountdownSeconds(): int`
- `$event->setCountdownSeconds(int $countdownSeconds): void` (clamped to `>= 0`)

```php
use Newlandpe\AdvancedHomes\event\HomeTeleportStartEvent;
use pocketmine\event\Listener;

class MyHomeTeleportStartListener implements Listener {

    /**
     * @param HomeTeleportStartEvent $event
     * @priority NORMAL
     */
    public function onHomeTeleportStart(HomeTeleportStartEvent $event): void {
        $player = $event->getPlayer();

        if ($player->hasPermission("myplugin.home.instant")) {
            $event->setCountdownSeconds(0);
        }
    }
}
```

### HomeTeleportEvent

Dispatched immediately before the player is teleported to their home (after the countdown reaches `0`, or immediately when the countdown is `0`). This event is **cancellable** — calling `$event->cancel()` prevents the teleportation (and dispatches `HomeTeleportCancelEvent` with `REASON_CANCELLED` if a countdown was active).

**Methods:**
- `$event->getPlayer(): Player`
- `$event->getHomeName(): string`
- `$event->getDestination(): pocketmine\world\Position`
- `$event->setDestination(Position $destination): void`

```php
use Newlandpe\AdvancedHomes\event\HomeTeleportEvent;
use pocketmine\event\Listener;

class MyHomeTeleportListener implements Listener {

    /**
     * @param HomeTeleportEvent $event
     * @priority NORMAL
     */
    public function onHomeTeleport(HomeTeleportEvent $event): void {
        $player = $event->getPlayer();
        $destination = $event->getDestination();

        $player->getServer()->getLogger()->info(
            "{$player->getName()} teleported to home {$event->getHomeName()} in {$destination->getWorld()->getFolderName()}."
        );
    }
}
```

### HomeTeleportCancelEvent

Dispatched when an active home teleport countdown is cancelled before completion. This event is **not cancellable**.

**Methods & constants:**
- `$event->getPlayer(): Player`
- `$event->getHomeName(): string`
- `$event->getReason(): string` — one of `HomeTeleportCancelEvent::REASON_QUIT` (`'quit'`), `REASON_CANCELLED` (`'cancelled'`), or `REASON_SHUTDOWN` (`'shutdown'`)

```php
use Newlandpe\AdvancedHomes\event\HomeTeleportCancelEvent;
use pocketmine\event\Listener;

class MyHomeTeleportCancelListener implements Listener {

    /**
     * @param HomeTeleportCancelEvent $event
     * @priority NORMAL
     */
    public function onHomeTeleportCancel(HomeTeleportCancelEvent $event): void {
        $player = $event->getPlayer();

        if ($event->getReason() === HomeTeleportCancelEvent::REASON_CANCELLED) {
            $player->sendMessage("§cTeleport to {$event->getHomeName()} was cancelled.");
        }
    }
}
```

### Registering Event Listeners

Register your listener classes in your plugin's `onEnable()` method:

```php
$pluginManager = $this->getServer()->getPluginManager();
$pluginManager->registerEvents(new MyHomeCreateListener(), $this);
$pluginManager->registerEvents(new MyHomeUpdateListener(), $this);
$pluginManager->registerEvents(new MyHomeDeleteListener(), $this);
$pluginManager->registerEvents(new MyHomeTeleportStartListener(), $this);
$pluginManager->registerEvents(new MyHomeTeleportListener(), $this);
$pluginManager->registerEvents(new MyHomeTeleportCancelListener(), $this);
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
