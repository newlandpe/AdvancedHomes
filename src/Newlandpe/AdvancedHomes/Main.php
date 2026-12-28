<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes;

use Newlandpe\AdvancedHomes\Command\DeleteHomeCommand;
use Newlandpe\AdvancedHomes\Command\HomeCommand;
use Newlandpe\AdvancedHomes\Command\SetHomeCommand;
use Newlandpe\AdvancedHomes\Manager\ConfigManager;
use Newlandpe\AdvancedHomes\Manager\DatabaseManager;
use Newlandpe\AdvancedHomes\Manager\FormManager;
use Newlandpe\AdvancedHomes\Manager\HomeManager;
use Newlandpe\AdvancedHomes\Manager\TeleportManager;
use Newlandpe\AdvancedHomes\RankProvider\PurePermsRankProvider;
use Newlandpe\AdvancedHomes\RankProvider\RankSystemRankProvider;
use Newlandpe\Language\PluginTranslator;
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
		$this->saveResource("languages/en_US.yml");
		$this->saveResource("languages/uk_UA.yml");

		$this->translator = PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $this->getConfig()->get("language", "en_US")
		);

		$pluginManager = $this->getServer()->getPluginManager();
		$adapterName = $this->getConfig()->getNested("home_limits.adapter", "RankSystem");
		$rankProvider = null;
		switch ($adapterName) {
			case "RankSystem":
				$rankSystem = $pluginManager->getPlugin("RankSystem");
				if ($rankSystem !== null) {
					$rankProvider = new RankSystemRankProvider($rankSystem);
				} else {
					$this->getLogger()->warning("The configured RankSystem adapter is unavailable.");
				}
				break;
			case "PurePerms":
				$purePerms = $pluginManager->getPlugin("PurePerms");
				if ($purePerms !== null) {
					$rankProvider = new PurePermsRankProvider($purePerms);
				} else {
					$this->getLogger()->warning("The configured PurePerms adapter is unavailable.");
				}
				break;
			default:
				$this->getLogger()->warning("Unknown home limit adapter: " . (is_string($adapterName) ? $adapterName : gettype($adapterName)));
				break;
		}

		$this->configManager = new ConfigManager($this, $this->translator, $rankProvider);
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
		$this->teleportManager = new TeleportManager($this, $this->configManager);
		$this->homeManager = new HomeManager($this->databaseManager, $this->configManager, $this->teleportManager);
		$this->formManager = new FormManager($this->configManager, $this->homeManager);
		$this->getServer()->getCommandMap()->registerAll($this->getName(), [
			new HomeCommand($this),
			new SetHomeCommand($this),
			new DeleteHomeCommand($this),
		]);

		$this->databaseManager->initialize(
			function() : void {
				$this->getServer()->getPluginManager()->registerEvents($this->teleportManager, $this);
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
