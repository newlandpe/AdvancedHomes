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

namespace Newlandpe\AdvancedHomes;

use Newlandpe\AdvancedHomes\command\DeleteHomeCommand;
use Newlandpe\AdvancedHomes\command\HomeCommand;
use Newlandpe\AdvancedHomes\command\SetHomeCommand;
use Newlandpe\AdvancedHomes\manager\ConfigManager;
use Newlandpe\AdvancedHomes\manager\DatabaseManager;
use Newlandpe\AdvancedHomes\manager\HomeManager;
use Newlandpe\AdvancedHomes\manager\TeleportManager;
use Newlandpe\AdvancedHomes\i18n\PrefixedTranslator;
use Newlandpe\AdvancedHomes\rank\PurePermsRankProvider;
use Newlandpe\AdvancedHomes\rank\RankSystemRankProvider;
use Newlandpe\Language\PluginTranslator;
use Newlandpe\Language\TranslatorInterface;
use pocketmine\plugin\PluginBase;
use poggit\libasynql\DataConnector;
use poggit\libasynql\libasynql;
use poggit\libasynql\SqlError;
use Throwable;

final class Main extends PluginBase {

	private TranslatorInterface $translator;
	private ?DataConnector $database = null;
	private ?DatabaseManager $databaseManager = null;
	private ?ConfigManager $configManager = null;
	private ?HomeManager $homeManager = null;
	private ?TeleportManager $teleportManager = null;

	protected function onEnable() : void {
		$this->saveDefaultConfig();
		$this->saveResource("languages/en_US.yml");
		$this->saveResource("languages/uk_UA.yml");

		$this->translator = new PrefixedTranslator(PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $this->getConfig()->get("language", "en_US")
		));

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

	public function getTranslator() : TranslatorInterface {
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
}
