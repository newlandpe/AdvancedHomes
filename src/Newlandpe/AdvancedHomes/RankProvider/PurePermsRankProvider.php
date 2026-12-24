<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\RankProvider;

use pocketmine\player\Player;

final class PurePermsRankProvider implements RankProvider {

	public function __construct(private object $purePerms) {
	}

	public function getName() : string {
		return "PurePerms";
	}

	public function getRankName(Player $player) : ?string {
		if (!method_exists($this->purePerms, "getUserDataMgr")) {
			return null;
		}

		$userDataManager = $this->purePerms->getUserDataMgr();
		if (!is_object($userDataManager) || !method_exists($userDataManager, "getGroup")) {
			return null;
		}

		$group = $userDataManager->getGroup($player);
		if (!is_object($group) || !method_exists($group, "getName")) {
			return null;
		}

		$name = $group->getName();
		return is_string($name) ? $name : null;
	}
}
