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

namespace Newlandpe\AdvancedHomes\manager;

use Newlandpe\AdvancedHomes\rank\RankProvider;
use Newlandpe\Language\TranslatorInterface;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;

final class ConfigManager {

	private Config $config;

	public function __construct(
		PluginBase $plugin,
		private TranslatorInterface $translator,
		private ?RankProvider $rankProvider
	) {
		$this->config = $plugin->getConfig();
	}

	public function getMessage(string $key, ?Player $player = null, array $args = []) : string {
		return $this->translator->translateFor($player, "messages." . $key, $args);
	}

	/** @param array<string, mixed> $args */
	public function getFormText(string $key, ?Player $player = null, array $args = []) : string {
		return $this->translator->translateFor($player, "forms." . $key, $args);
	}

	public function getButtonIcon(string $key) : string {
		$defaults = [
			"home-list" => "textures/newland/icons/home",
			"delete-home" => "textures/newland/icons/trash"
		];
		$icons = $this->config->get("button-icons", []);
		$default = $defaults[$key] ?? "";
		if(!is_array($icons) || !array_key_exists($key, $icons)){
			return $default;
		}
		return is_string($icons[$key]) ? $icons[$key] : $default;
	}

	public function getMaxHomes(Player $player) : int {
		$homeLimits = $this->config->get("home_limits");
		if (!is_array($homeLimits)) {
			$legacyPermissions = $this->config->get("permissions", []);
			$defaultLimit = is_array($legacyPermissions) ? ($legacyPermissions["default_limit"] ?? 2) : 2;
			return max(0, (int) $defaultLimit);
		}

		$maxHomes = max(0, (int) ($homeLimits["default"] ?? 2));
		$rankLimits = $homeLimits["ranks"] ?? [];
		if (!is_array($rankLimits)) {
			return $maxHomes;
		}

		$rankNames = $this->rankProvider?->getRankNames($player) ?? [];
		if (!(bool) ($homeLimits["inherit"] ?? false)) {
			$rankNames = array_slice($rankNames, 0, 1);
		}

		foreach ($rankNames as $rankName) {
			if (array_key_exists($rankName, $rankLimits)) {
				$maxHomes = max($maxHomes, (int) $rankLimits[$rankName]);
			}
		}

		return $maxHomes;
	}

	public function isWorldBanned(string $worldName) : bool {
		$worlds = $this->config->get("banned_worlds", []);
		if (!is_array($worlds)) {
			return false;
		}

		foreach ($worlds as $bannedWorld) {
			if (strcasecmp((string) $bannedWorld, $worldName) === 0) {
				return true;
			}
		}

		return false;
	}

	public function isOverwriteAllowed() : bool {
		return (bool) $this->config->get("allow_overwrite", true);
	}

	public function shouldConfirmOverwrite() : bool {
		return $this->isOverwriteAllowed() && (bool) $this->config->get("confirm_overwrite", true);
	}

	public function getTeleportCountdownSeconds() : int {
		$teleport = $this->config->get("teleport", []);
		return max(0, (int) (is_array($teleport) ? ($teleport["countdown_seconds"] ?? 6) : 6));
	}
}
