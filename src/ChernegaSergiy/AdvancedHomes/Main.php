<?php

declare(strict_types=1);

namespace ChernegaSergiy\AdvancedHomes;

use Newlandpe\Language\PluginTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use poggit\libasynql\DataConnector;
use poggit\libasynql\libasynql;
use poggit\libasynql\SqlError;
use Throwable;

final class Main extends PluginBase {

	private PluginTranslator $translator;
	private ?DataConnector $database = null;
	private ?DatabaseManager $databaseManager = null;
	private ?ConfigManager $configManager = null;
	private ?HomeManager $homeManager = null;
	private ?TeleportManager $teleportManager = null;
	private ?FormManager $formManager = null;

	protected function onEnable() : void {
		$this->saveDefaultConfig();
		$this->saveResource("locales/en_US.yml");
		$this->saveResource("locales/ru_RU.yml");

		$this->translator = PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "locales",
			defaultLocale: (string) $this->getConfig()->get("language", "en_US")
		);

		$this->configManager = new ConfigManager($this, $this->translator);
		try {
			$this->database = libasynql::create($this, $this->getConfig()->get("database"), [
				"sqlite" => "sqlite.sql",
			]);
		} catch (Throwable $error) {
			$this->getLogger()->critical("Could not initialize the homes database: " . $error->getMessage());
			$this->getServer()->getPluginManager()->disablePlugin($this);
			return;
		}

		$this->databaseManager = new DatabaseManager($this->database);
		$this->homeManager = new HomeManager($this->databaseManager, $this->configManager);
		$this->teleportManager = new TeleportManager($this, $this->configManager);
		$this->formManager = new FormManager($this->configManager, $this->homeManager, $this->teleportManager);

		$this->databaseManager->initialize(
			function() : void {
				$this->getServer()->getPluginManager()->registerEvents($this->teleportManager, $this);
				$this->getLogger()->info($this->translator->translate("en_US", "messages.on_enable"));
			},
			function(SqlError $error) : void {
				$this->getLogger()->critical("Could not initialize the homes database: " . $error->getMessage());
				$this->getServer()->getPluginManager()->disablePlugin($this);
			}
		);
	}

	protected function onDisable() : void {
		$this->teleportManager?->cancelAll();
		$this->databaseManager?->close();
	}

	public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool {
		if ($this->configManager === null || $this->databaseManager === null || !$this->databaseManager->isInitialized()) {
			$sender->sendMessage($this->translator->translateFor($sender, "messages.database_error"));
			return true;
		}
		if (!$sender instanceof Player) {
			$sender->sendMessage($this->translator->translateFor($sender, "messages.command_only_for_players"));
			return true;
		}

		switch (strtolower($command->getName())) {
			case "home":
				if ($this->teleportManager?->isTeleporting($sender->getName())) {
					$sender->sendMessage($this->configManager->getMessage("teleport_in_progress", $sender));
					return true;
				}
				$this->formManager?->showHomeMenu($sender);
				return true;
			case "sethome":
				$this->formManager?->showSetHomeMenu($sender);
				return true;
			case "delhome":
				$this->formManager?->showDeleteHomeMenu($sender);
				return true;
		}

		return false;
	}

	public function getTranslator() : PluginTranslator {
		return $this->translator;
	}

	public function getConfigManager() : ConfigManager {
		return $this->configManager;
	}

	public function getDatabaseManager() : DatabaseManager {
		return $this->databaseManager;
	}

	public function getHomeManager() : HomeManager {
		return $this->homeManager;
	}

	public function getTeleportManager() : TeleportManager {
		return $this->teleportManager;
	}

	public function getFormManager() : FormManager {
		return $this->formManager;
	}
}
