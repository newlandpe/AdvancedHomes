<?php

declare(strict_types=1);

namespace ChernegaSergiy\AdvancedHomes\Command;

use ChernegaSergiy\AdvancedHomes\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class DeleteHomeCommand extends Command implements PluginOwned {

	public function __construct(private Main $plugin) {
		parent::__construct("delhome", "Open the home deletion menu", "/delhome");
		$this->setPermission("advancedhomes.command.delhome");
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

		$this->plugin->getFormManager()->showDeleteHomeMenu($sender);
		return true;
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}
}
