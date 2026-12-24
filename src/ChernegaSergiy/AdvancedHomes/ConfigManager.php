<?php

declare(strict_types=1);

namespace ChernegaSergiy\AdvancedHomes;

use Newlandpe\Language\PluginTranslator;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;

final class ConfigManager {

	private Config $config;

	public function __construct(
		PluginBase $plugin,
		private PluginTranslator $translator
	) {
		$this->config = $plugin->getConfig();
	}

	public function getMessage(string $key, ?Player $player = null, array $args = []) : string {
		return $this->translator->translateFor($player, "messages." . $key, $args);
	}

	public function getMaxHomes(Player $player) : int {
		$permissions = $this->config->get("permissions", []);
		$maxHomes = max(0, (int) ($permissions["default_limit"] ?? 2));
		$counts = $permissions["counts"] ?? [];

		if (!is_array($counts)) {
			return $maxHomes;
		}

		foreach ($counts as $permission => $limit) {
			if ($player->hasPermission((string) $permission)) {
				$maxHomes = max($maxHomes, (int) $limit);
			}
		}

		return $maxHomes;
	}

	public function isWorldBanned(string $worldName) : bool {
		$worlds = $this->config->get("banned_worlds", []);
		if (!is_array($worlds)) {
			return false;
		}

		foreach ($worlds as $bannedWorld) {
			if (strcasecmp((string) $bannedWorld, $worldName) === 0) {
				return true;
			}
		}

		return false;
	}

	public function getTeleportCountdownSeconds() : int {
		$teleport = $this->config->get("teleport", []);
		return max(0, (int) (is_array($teleport) ? ($teleport["countdown_seconds"] ?? 6) : 6));
	}
}
