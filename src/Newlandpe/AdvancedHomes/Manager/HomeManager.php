<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\Manager;

use Closure;
use pocketmine\player\Player;

final class HomeManager {

	public function __construct(
		private DatabaseManager $database,
		private ConfigManager $config,
		private TeleportManager $teleports
	) {}

	/** @param callable(array<int, array{home_name: string, x: float, y: float, z: float, world: string}>): void $onSuccess */
	public function getPlayerHomes(Player $player, callable $onSuccess, ?callable $onError = null) : void {
		$this->database->getPlayerHomes(
			$player->getName(),
			$onSuccess,
			$onError ?? function() use ($player) : void {
				$player->sendMessage($this->config->getMessage("homes_load_error", $player));
			}
		);
	}

	/** @param callable(array{home_name: string, x: float, y: float, z: float, world: string}): void $onFound */
	public function findHome(Player $player, string $homeName, callable $onFound) : void {
		$homeName = trim($homeName);
		if ($homeName === "") {
			$player->sendMessage($this->config->getMessage("empty_name", $player));
			return;
		}

		$target = mb_strtolower($homeName);
		$this->getPlayerHomes($player, function(array $homes) use ($player, $homeName, $target, $onFound) : void {
			if (!$player->isOnline()) {
				return;
			}
			foreach ($homes as $home) {
				if (mb_strtolower($home["home_name"]) === $target) {
					$onFound($home);
					return;
				}
			}
			$player->sendMessage($this->config->getMessage("home_not_found", $player, ["home_name" => $homeName]));
		});
	}

	public function teleportToHome(Player $player, string $homeName) : void {
		$this->findHome($player, $homeName, function(array $home) use ($player) : void {
			$this->startTeleport($player, $home);
		});
	}

	/** @param array{home_name: string, x: float, y: float, z: float, world: string} $home */
	public function teleportToHomeData(Player $player, array $home) : void {
		$this->startTeleport($player, $home);
	}

	/** @param array{home_name: string, x: float, y: float, z: float, world: string} $home */
	private function startTeleport(Player $player, array $home) : void {
		if (!$player->isOnline()) {
			return;
		}
		if ($this->teleports->isTeleporting($player->getName())) {
			$player->sendMessage($this->config->getMessage("teleport_in_progress", $player));
			return;
		}
		$this->teleports->startTeleportCountdown(
			$player,
			$home["home_name"],
			(float) $home["x"],
			(float) $home["y"],
			(float) $home["z"],
			$home["world"]
		);
	}

	/** @param (Closure(string): void)|null $onOverwriteConfirm */
	public function createHome(Player $player, string $homeName, ?Closure $onOverwriteConfirm = null) : void {
		$homeName = trim($homeName);
		if ($homeName === "") {
			$player->sendMessage($this->config->getMessage("empty_name", $player));
			return;
		}

		$this->getPlayerHomes($player, function(array $homes) use ($player, $homeName, $onOverwriteConfirm) : void {
			if (!$player->isOnline()) {
				return;
			}
			$worldName = $player->getWorld()->getFolderName();
			if ($this->config->isWorldBanned($worldName)) {
				$player->sendMessage($this->config->getMessage("banned_world", $player));
				return;
			}

			$position = $player->getPosition();
			$target = mb_strtolower($homeName);
			foreach ($homes as $home) {
				if (mb_strtolower($home["home_name"]) === $target) {
					$storedName = $home["home_name"];
					if (!$this->config->isOverwriteAllowed()) {
						$player->sendMessage($this->config->getMessage("home_exists", $player, ["home_name" => $storedName]));
						return;
					}
					if ($onOverwriteConfirm !== null && $this->config->shouldConfirmOverwrite()) {
						$onOverwriteConfirm($storedName);
						return;
					}
					$this->database->updateHome(
						$player->getName(),
						$storedName,
						$position->getX(),
						$position->getY(),
						$position->getZ(),
						$worldName,
						function(bool $updated) use ($player, $storedName) : void {
							$key = $updated ? "home_updated" : "home_not_found";
							$player->sendMessage($this->config->getMessage($key, $player, ["home_name" => $storedName]));
						},
						function() use ($player) : void {
							$player->sendMessage($this->config->getMessage("home_create_error", $player));
						}
					);
					return;
				}
			}

			if (count($homes) >= $this->config->getMaxHomes($player)) {
				$player->sendMessage($this->config->getMessage("limit_reached", $player));
				return;
			}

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

	public function updateHome(Player $player, string $homeName) : void {
		$homeName = trim($homeName);
		if ($homeName === "") {
			$player->sendMessage($this->config->getMessage("empty_name", $player));
			return;
		}
		if (!$this->config->isOverwriteAllowed()) {
			$player->sendMessage($this->config->getMessage("home_exists", $player, ["home_name" => $homeName]));
			return;
		}
		if ($this->config->isWorldBanned($player->getWorld()->getFolderName())) {
			$player->sendMessage($this->config->getMessage("banned_world", $player));
			return;
		}

		$this->findHome($player, $homeName, function(array $home) use ($player) : void {
			if (!$player->isOnline()) {
				return;
			}
			$worldName = $player->getWorld()->getFolderName();
			if ($this->config->isWorldBanned($worldName)) {
				$player->sendMessage($this->config->getMessage("banned_world", $player));
				return;
			}
			$storedName = $home["home_name"];
			$position = $player->getPosition();
			$this->database->updateHome(
				$player->getName(),
				$storedName,
				$position->getX(),
				$position->getY(),
				$position->getZ(),
				$worldName,
				function(bool $updated) use ($player, $storedName) : void {
					$key = $updated ? "home_updated" : "home_not_found";
					$player->sendMessage($this->config->getMessage($key, $player, ["home_name" => $storedName]));
				},
				function() use ($player) : void {
					$player->sendMessage($this->config->getMessage("home_create_error", $player));
				}
			);
		});
	}

	public function deleteHome(Player $player, string $homeName) : void {
		$this->findHome($player, $homeName, function(array $home) use ($player) : void {
			$storedName = $home["home_name"];
			$this->database->deleteHome(
				$player->getName(),
				$storedName,
				function(bool $deleted) use ($player, $storedName) : void {
					$key = $deleted ? "home_deleted" : "home_not_found";
					$player->sendMessage($this->config->getMessage($key, $player, ["home_name" => $storedName]));
				},
				function() use ($player) : void {
					$player->sendMessage($this->config->getMessage("homes_load_error", $player));
				}
			);
		});
	}
}
