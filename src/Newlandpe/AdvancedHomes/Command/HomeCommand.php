<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\Command;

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
			$this->plugin->getHomeManager()->findHome($sender, implode(" ", $args), function(array $home) use ($sender) : void {
				if (!$sender->isOnline()) {
					return;
				}
				if ($this->plugin->getTeleportManager()->isTeleporting($sender->getName())) {
					$sender->sendMessage($this->plugin->getConfigManager()->getMessage("teleport_in_progress", $sender));
					return;
				}
				$this->plugin->getTeleportManager()->startTeleportCountdown(
					$sender,
					$home["home_name"],
					(float) $home["x"],
					(float) $home["y"],
					(float) $home["z"],
					$home["world"]
				);
			});
			return true;
		}

		$this->plugin->getFormManager()->showHomeMenu($sender);
		return true;
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}
}
