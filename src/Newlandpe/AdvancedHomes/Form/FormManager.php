<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\Form;

use Newlandpe\AdvancedHomes\ConfigManager;
use Newlandpe\AdvancedHomes\HomeManager;
use Newlandpe\AdvancedHomes\TeleportManager;
use pocketmine\player\Player;

final class FormManager {

	public function __construct(
		private ConfigManager $config,
		private HomeManager $homes,
		private TeleportManager $teleports
	) {}

	public function showHomeMenu(Player $player) : void {
		$this->homes->getPlayerHomes($player, function(array $homes) use ($player) : void {
			if (!$player->isOnline()) {
				return;
			}
			if ($homes === []) {
				$player->sendMessage($this->config->getMessage("no_homes", $player));
				return;
			}

			$player->sendForm(new HomeListForm($player, $homes, $this->config, function(Player $player, array $home) : void {
				$this->teleports->startTeleportCountdown(
					$player,
					$home["home_name"],
					(float) $home["x"],
					(float) $home["y"],
					(float) $home["z"],
					$home["world"]
				);
			}));
		});
	}

	public function showSetHomeMenu(Player $player) : void {
		$player->sendForm(new SetHomeForm($player, $this->config, function(Player $player, string $homeName) : void {
			if ($homeName === "") {
				$player->sendMessage($this->config->getMessage("empty_name", $player));
				return;
			}

			$this->homes->getPlayerHomes($player, function(array $homes) use ($player, $homeName) : void {
				if (!$player->isOnline()) {
					return;
				}
				$target = mb_strtolower($homeName);
				foreach ($homes as $home) {
					if (mb_strtolower($home["home_name"]) === $target) {
						if (!$this->config->isOverwriteAllowed()) {
							$player->sendMessage($this->config->getMessage("home_exists", $player, ["home_name" => $home["home_name"]]));
							return;
						}
						if ($this->config->isWorldBanned($player->getWorld()->getFolderName())) {
							$player->sendMessage($this->config->getMessage("banned_world", $player));
							return;
						}
						if ($this->config->shouldConfirmOverwrite()) {
							$this->showOverwriteConfirmMenu($player, $home["home_name"]);
						} else {
							$this->homes->updateHome($player, $home["home_name"]);
						}
						return;
					}
				}
				$this->homes->createHome($player, $homeName);
			});
		}));
	}

	private function showOverwriteConfirmMenu(Player $player, string $homeName) : void {
		$player->sendForm(new OverwriteConfirmForm($player, $homeName, $this->config, function(Player $player, bool $confirmed) use ($homeName) : void {
			if ($confirmed) {
				$this->homes->updateHome($player, $homeName);
			}
		}));
	}

	public function showDeleteHomeMenu(Player $player) : void {
		$this->homes->getPlayerHomes($player, function(array $homes) use ($player) : void {
			if (!$player->isOnline()) {
				return;
			}
			if ($homes === []) {
				$player->sendMessage($this->config->getMessage("no_homes", $player));
				return;
			}

			$player->sendForm(new DeleteHomeForm($player, $homes, $this->config, function(Player $player, string $homeName) : void {
				$this->homes->deleteHome($player, $homeName);
			}));
		});
	}
}
