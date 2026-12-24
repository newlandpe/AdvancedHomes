<?php

declare(strict_types=1);

namespace ChernegaSergiy\AdvancedHomes;

use jojoe77777\FormAPI\CustomForm;
use jojoe77777\FormAPI\SimpleForm;
use pocketmine\player\Player;

final class FormManager {

	public function __construct(
		private ConfigManager $config,
		private HomeManager $homes,
		private TeleportManager $teleports
	) {}

	public function showHomeMenu(Player $player) : void {
		$this->homes->getPlayerHomes($player, function(array $homes) use ($player) : void {
			if ($homes === []) {
				$player->sendMessage($this->config->getMessage("no_homes", $player));
				return;
			}

			$form = new SimpleForm(function(Player $player, ?int $choice) use ($homes) : void {
				if ($choice === null || !isset($homes[$choice])) {
					return;
				}

				$home = $homes[$choice];
				$this->teleports->startTeleportCountdown(
					$player,
					$home["home_name"],
					(float) $home["x"],
					(float) $home["y"],
					(float) $home["z"],
					$home["world"]
				);
			});
			$form->setTitle($this->config->getMessage("menus.home_title", $player));
			$form->setContent($this->config->getMessage("menus.home_content", $player));
			foreach ($homes as $home) {
				$form->addButton($home["home_name"]);
			}
			$player->sendForm($form);
		});
	}

	public function showSetHomeMenu(Player $player) : void {
		$form = new CustomForm(function(Player $player, ?array $data) : void {
			if ($data === null) {
				return;
			}
			$this->homes->createHome($player, trim((string) ($data["home_name"] ?? "")));
		});
		$form->setTitle($this->config->getMessage("menus.set_title", $player));
		$form->addInput(
			$this->config->getMessage("menus.set_input_text", $player),
			$this->config->getMessage("menus.set_input_hint", $player),
			"",
			"home_name"
		);
		$player->sendForm($form);
	}

	public function showDeleteHomeMenu(Player $player) : void {
		$this->homes->getPlayerHomes($player, function(array $homes) use ($player) : void {
			if ($homes === []) {
				$player->sendMessage($this->config->getMessage("no_homes", $player));
				return;
			}

			$form = new SimpleForm(function(Player $player, ?int $choice) use ($homes) : void {
				if ($choice !== null && isset($homes[$choice])) {
					$this->homes->deleteHome($player, $homes[$choice]["home_name"]);
				}
			});
			$form->setTitle($this->config->getMessage("menus.del_title", $player));
			$form->setContent($this->config->getMessage("menus.del_content", $player));
			foreach ($homes as $home) {
				$form->addButton($home["home_name"]);
			}
			$player->sendForm($form);
		});
	}
}
