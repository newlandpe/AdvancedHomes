<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\Manager;

use Newlandpe\AdvancedHomes\Form\DeleteHomeForm;
use Newlandpe\AdvancedHomes\Form\HomeListForm;
use Newlandpe\AdvancedHomes\Form\OverwriteConfirmForm;
use Newlandpe\AdvancedHomes\Form\SetHomeForm;
use pocketmine\player\Player;

final class FormManager {

	public function __construct(
		private ConfigManager $config,
		private HomeManager $homes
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
				$this->homes->teleportToHomeData($player, $home);
			}));
		});
	}

	public function showSetHomeMenu(Player $player) : void {
		$player->sendForm(new SetHomeForm($player, $this->config, function(Player $player, string $homeName) : void {
			$this->homes->createHome($player, $homeName, function(string $storedName) use ($player) : void {
				$this->showOverwriteConfirmMenu($player, $storedName);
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
