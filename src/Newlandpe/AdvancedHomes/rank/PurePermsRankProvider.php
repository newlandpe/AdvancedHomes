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

final class PurePermsRankProvider implements RankProvider {

	public function __construct(private object $purePerms) {
	}

	public function getRankNames(Player $player) : array {
		if (!method_exists($this->purePerms, "getUserDataMgr")) {
			return [];
		}

		$userDataManager = $this->purePerms->getUserDataMgr();
		if (!is_object($userDataManager) || !method_exists($userDataManager, "getGroup")) {
			return [];
		}

		$group = $userDataManager->getGroup($player);
		if (!is_object($group) || !method_exists($group, "getName")) {
			return [];
		}

		$rankNames = [];
		$seen = [];
		$this->collectRankNames($group, $rankNames, $seen);

		return $rankNames;
	}

	/** @param list<string> $rankNames @param array<string, true> $seen */
	private function collectRankNames(object $group, array &$rankNames, array &$seen) : void {
		if (!method_exists($group, "getName")) {
			return;
		}

		$name = $group->getName();
		if (!is_string($name) || isset($seen[$name])) {
			return;
		}

		$seen[$name] = true;
		$rankNames[] = $name;
		if (!method_exists($group, "getParentGroups")) {
			return;
		}

		$parents = $group->getParentGroups();
		if (!is_array($parents)) {
			return;
		}

		foreach ($parents as $parent) {
			if (is_object($parent)) {
				$this->collectRankNames($parent, $rankNames, $seen);
			}
		}
	}
}
