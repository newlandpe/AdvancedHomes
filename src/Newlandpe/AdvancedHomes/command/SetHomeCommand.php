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

use Newlandpe\AdvancedHomes\form\OverwriteConfirmForm;
use Newlandpe\AdvancedHomes\form\SetHomeForm;
use Newlandpe\AdvancedHomes\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class SetHomeCommand extends Command implements PluginOwned {

	public function __construct(private Main $plugin) {
		$translator = $plugin->getTranslator();
		parent::__construct("sethome", $translator->translate($translator->getDefaultLocale(), "messages.sethome_command_description"), "/sethome [name]");
		$this->setPermission("advancedhomes.command.sethome");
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

		if ($args !== []) {
			$this->plugin->getHomeManager()->createHome($sender, implode(" ", $args));
			return true;
		}

		$config = $this->plugin->getConfigManager();
		$homes = $this->plugin->getHomeManager();
		$sender->sendForm(new SetHomeForm($sender, $config, static function(Player $player, string $homeName) use ($config, $homes) : void {
			$homes->createHome($player, $homeName, static function(string $storedName) use ($player, $config, $homes) : void {
				$player->sendForm(new OverwriteConfirmForm($player, $storedName, $config, static function(Player $player, bool $confirmed) use ($storedName, $homes) : void {
					if ($confirmed) {
						$homes->updateHome($player, $storedName);
					}
				}));
			});
		}));
		return true;
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}
}
