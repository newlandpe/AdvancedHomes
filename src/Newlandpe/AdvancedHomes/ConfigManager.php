<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes;

use Newlandpe\AdvancedHomes\RankProvider\RankProvider;
use Newlandpe\Language\PluginTranslator;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;

final class ConfigManager {

	private Config $config;

	public function __construct(
		PluginBase $plugin,
		private PluginTranslator $translator,
		/** @var RankProvider[] */
		private array $rankProviders
	) {
		$this->config = $plugin->getConfig();
	}

	public function getMessage(string $key, ?Player $player = null, array $args = []) : string {
		return $this->translator->translateFor($player, "messages." . $key, $args);
	}

	public function getMaxHomes(Player $player) : int {
		$homeLimits = $this->config->get("home_limits");
		if (!is_array($homeLimits)) {
			$legacyPermissions = $this->config->get("permissions", []);
			$defaultLimit = is_array($legacyPermissions) ? ($legacyPermissions["default_limit"] ?? 2) : 2;
			return max(0, (int) $defaultLimit);
		}

		$maxHomes = max(0, (int) ($homeLimits["default"] ?? 2));
		$rankLimits = $homeLimits["ranks"] ?? [];
		if (!is_array($rankLimits)) {
			return $maxHomes;
		}

		foreach ($this->rankProviders as $provider) {
			$rankName = $provider->getRankName($player);
			$providerLimits = $rankLimits[$provider->getName()] ?? null;
			if ($rankName === null || !is_array($providerLimits) || !array_key_exists($rankName, $providerLimits)) {
				continue;
			}

			$maxHomes = max($maxHomes, (int) $providerLimits[$rankName]);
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
