<?php

/*
 *
 *     _       _                               _ _   _
 *    / \   __| |_   ____ _ _ __   ___ ___  __| | | | | ___  _ __ ___   ___  ___
 *   / _ \ / _` \ \ / / _` | '_ \ / __/ _ \/ _` | |_| |/ _ \| '_ ` _ \ / _ \/ __|
 *  / ___ \ (_| |\ V / (_| | | | | (_|  __/ (_| |  _  | (_) | | | | | |  __/\__ \
 * /_/   \_\__,_| \_/ \__,_|_| |_|\___\___|\__,_|_| |_|\___/|_| |_| |_|\___||___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the CSSM Unlimited License v2.0.
 *
 * This license permits unlimited use, modification, and distribution
 * for any purpose while maintaining authorship attribution.
 *
 * The software is provided "as is" without warranty of any kind.
 *
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 *
 */

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\command;

use Newlandpe\AdvancedHomes\form\HomeListForm;
use Newlandpe\AdvancedHomes\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class HomeCommand extends Command implements PluginOwned {

	public function __construct(private Main $plugin) {
		$translator = $plugin->getTranslator();
		parent::__construct("home", $translator->translate($translator->getDefaultLocale(), "messages.home_command_description"), "/home [name]");
		$this->setPermission("advancedhomes.command.home");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) : bool {
		if (!$sender instanceof Player) {
			$sender->sendMessage($this->plugin->getTranslator()->translateFor($sender, "messages.command_only_for_players"));
			return true;
		}
		if (!$this->plugin->getDatabaseManager()->isInitialized()) {
			$sender->sendMessage($this->plugin->getConfigManager()->getMessage("database_error", $sender));
			return true;
		}
		if ($this->plugin->getTeleportManager()->isTeleporting($sender->getName())) {
			$sender->sendMessage($this->plugin->getConfigManager()->getMessage("teleport_in_progress", $sender));
			return true;
		}

		if ($args !== []) {
			$this->plugin->getHomeManager()->teleportToHome($sender, implode(" ", $args));
			return true;
		}

		$homes = $this->plugin->getHomeManager();
		$config = $this->plugin->getConfigManager();
		$homes->getPlayerHomes($sender, static function(array $playerHomes) use ($sender, $homes, $config) : void {
			if (!$sender->isOnline()) {
				return;
			}
			if ($playerHomes === []) {
				$sender->sendMessage($config->getMessage("no_homes", $sender));
				return;
			}
			$sender->sendForm(new HomeListForm($sender, $playerHomes, $config, static function(Player $player, array $home) use ($homes) : void {
				$homes->teleportToHomeData($player, $home);
			}));
		});
		return true;
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}
}
