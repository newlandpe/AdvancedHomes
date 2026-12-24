<?php

declare(strict_types=1);

namespace ChernegaSergiy\AdvancedHomes\Command;

use ChernegaSergiy\AdvancedHomes\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class SetHomeCommand extends Command implements PluginOwned {

	public function __construct(private Main $plugin) {
		parent::__construct("sethome", "Create a home at your current location", "/sethome");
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

		$this->plugin->getFormManager()->showSetHomeMenu($sender);
		return true;
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}
}
