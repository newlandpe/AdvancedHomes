<?php

declare(strict_types=1);

namespace ChernegaSergiy\AdvancedHomes;

use pocketmine\player\Player;

final class HomeManager {

	public function __construct(
		private DatabaseManager $database,
		private ConfigManager $config
	) {}

	public function getPlayerHomes(Player $player, callable $onSuccess, ?callable $onError = null) : void {
		$this->database->getPlayerHomes(
			$player->getName(),
			$onSuccess,
			$onError ?? function() use ($player) : void {
				$player->sendMessage($this->config->getMessage("homes_load_error", $player));
			}
		);
	}

	public function createHome(Player $player, string $homeName) : void {
		$homeName = trim($homeName);
		if ($homeName === "") {
			$player->sendMessage($this->config->getMessage("empty_name", $player));
			return;
		}

		$this->getPlayerHomes($player, function(array $homes) use ($player, $homeName) : void {
			if (count($homes) >= $this->config->getMaxHomes($player)) {
				$player->sendMessage($this->config->getMessage("limit_reached", $player));
				return;
			}

			$world = $player->getWorld();
			$worldName = $world->getFolderName();
			if ($this->config->isWorldBanned($worldName)) {
				$player->sendMessage($this->config->getMessage("banned_world", $player));
				return;
			}

			foreach ($homes as $home) {
				if (strcasecmp($home["home_name"], $homeName) === 0) {
					$player->sendMessage($this->config->getMessage("home_exists", $player, ["home_name" => $homeName]));
					return;
				}
			}

			$position = $player->getPosition();
			$this->database->createHome(
				$player->getName(),
				$homeName,
				$position->getX(),
				$position->getY(),
				$position->getZ(),
				$worldName,
				function() use ($player, $homeName) : void {
					$player->sendMessage($this->config->getMessage("home_created", $player, ["home_name" => $homeName]));
				},
				function() use ($player) : void {
					$player->sendMessage($this->config->getMessage("home_create_error", $player));
				}
			);
		});
	}

	public function deleteHome(Player $player, string $homeName) : void {
		$this->database->deleteHome(
			$player->getName(),
			$homeName,
			function(bool $deleted) use ($player, $homeName) : void {
				$key = $deleted ? "home_deleted" : "home_not_found";
				$player->sendMessage($this->config->getMessage($key, $player, ["home_name" => $homeName]));
			},
			function() use ($player) : void {
				$player->sendMessage($this->config->getMessage("homes_load_error", $player));
			}
		);
	}
}
