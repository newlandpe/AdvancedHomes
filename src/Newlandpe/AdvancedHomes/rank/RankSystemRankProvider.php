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

namespace Newlandpe\AdvancedHomes\rank;

use pocketmine\player\Player;

final class RankSystemRankProvider implements RankProvider {

	public function __construct(private object $rankSystem) {
	}

	public function getRankNames(Player $player) : array {
		if (!method_exists($this->rankSystem, "getSessionManager")) {
			return [];
		}

		$sessionManager = $this->rankSystem->getSessionManager();
		if (!is_object($sessionManager) || !method_exists($sessionManager, "get")) {
			return [];
		}

		$session = $sessionManager->get($player);
		if (!is_object($session) || !method_exists($session, "isInitialized") || !$session->isInitialized()) {
			return [];
		}
		if (!method_exists($session, "getHighestRank")) {
			return [];
		}

		$rank = $session->getHighestRank();
		if (!is_object($rank) || !method_exists($rank, "getName")) {
			return [];
		}

		$name = $rank->getName();
		return is_string($name) ? [$name] : [];
	}
}
