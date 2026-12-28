<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\Command;

use Newlandpe\AdvancedHomes\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class DeleteHomeCommand extends Command implements PluginOwned {

	public function __construct(private Main $plugin) {
		$translator = $plugin->getTranslator();
		parent::__construct("delhome", $translator->translate($translator->getDefaultLocale(), "messages.delhome_command_description"), "/delhome [name]");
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

		if ($args !== []) {
			$this->plugin->getHomeManager()->deleteHome($sender, implode(" ", $args));
			return true;
		}

		$this->plugin->getFormManager()->showDeleteHomeMenu($sender);
		return true;
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}
}
