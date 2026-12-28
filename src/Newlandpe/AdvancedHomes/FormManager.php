<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes;

use jojoe77777\FormAPI\CustomForm;
use jojoe77777\FormAPI\ModalForm;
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
			$form->setTitle($this->config->getFormText("home_title", $player));
			$form->setContent($this->config->getFormText("home_content", $player));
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
			$homeName = trim((string) ($data["home_name"] ?? ""));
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
		});
		$form->setTitle($this->config->getFormText("set_title", $player));
		$form->addInput(
			$this->config->getFormText("set_input_text", $player),
			$this->config->getFormText("set_input_hint", $player),
			"",
			"home_name"
		);
		$player->sendForm($form);
	}

	private function showOverwriteConfirmMenu(Player $player, string $homeName) : void {
		$form = new class(function(Player $player, bool $confirmed) use ($homeName) : void {
			if ($confirmed) {
				$this->homes->updateHome($player, $homeName);
			}
		}) extends ModalForm {
			/** @param mixed $data */
			public function handleResponse(Player $player, $data) : void {
				//a closed window sends null, which ModalForm rejects with a critical error
				if ($data !== null) {
					parent::handleResponse($player, $data);
				}
			}
		};
		$form->setTitle($this->config->getFormText("overwrite_title", $player));
		$form->setContent($this->config->getFormText("overwrite_content", $player, ["home_name" => $homeName]));
		$form->setButton1($this->config->getFormText("overwrite_confirm", $player));
		$form->setButton2($this->config->getFormText("overwrite_cancel", $player));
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
			$form->setTitle($this->config->getFormText("del_title", $player));
			$form->setContent($this->config->getFormText("del_content", $player));
			foreach ($homes as $home) {
				$form->addButton($home["home_name"]);
			}
			$player->sendForm($form);
		});
	}
}
