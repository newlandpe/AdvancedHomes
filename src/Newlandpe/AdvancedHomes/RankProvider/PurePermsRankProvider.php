<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\RankProvider;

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
