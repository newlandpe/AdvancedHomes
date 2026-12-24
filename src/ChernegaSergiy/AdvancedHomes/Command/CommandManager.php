<?php

declare(strict_types=1);

namespace ChernegaSergiy\AdvancedHomes\Command;

use ChernegaSergiy\AdvancedHomes\ConfigManager;
use ChernegaSergiy\AdvancedHomes\DatabaseManager;
use ChernegaSergiy\AdvancedHomes\FormManager;
use ChernegaSergiy\AdvancedHomes\TeleportManager;
use Newlandpe\Language\PluginTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandExecutor;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class CommandManager implements CommandExecutor {

	public function __construct(
		private PluginTranslator $translator,
		private ConfigManager $config,
		private DatabaseManager $database,
		private FormManager $forms,
		private TeleportManager $teleports
	) {}

	public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool {
		if (!$sender instanceof Player) {
			$sender->sendMessage($this->translator->translateFor($sender, "messages.command_only_for_players"));
			return true;
		}
		if (!$this->database->isInitialized()) {
			$sender->sendMessage($this->config->getMessage("database_error", $sender));
			return true;
		}

		switch (strtolower($command->getName())) {
			case "home":
				if ($this->teleports->isTeleporting($sender->getName())) {
					$sender->sendMessage($this->config->getMessage("teleport_in_progress", $sender));
					return true;
				}
				$this->forms->showHomeMenu($sender);
				return true;
			case "sethome":
				$this->forms->showSetHomeMenu($sender);
				return true;
			case "delhome":
				$this->forms->showDeleteHomeMenu($sender);
				return true;
		}

		return false;
	}
}
