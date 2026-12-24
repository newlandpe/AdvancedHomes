<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes;

use pocketmine\player\Player;

final class RankAdapter {

	public function __construct(
		private ?object $rankSystem,
		private ?object $purePerms
	) {
	}

	/** @return string[] */
	public function getRankNames(Player $player) : array {
		$ranks = [];

		$rankSystemName = $this->getRankSystemRankName($player);
		if ($rankSystemName !== null) {
			$ranks[] = $rankSystemName;
		}

		$purePermsName = $this->getPurePermsRankName($player);
		if ($purePermsName !== null) {
			$ranks[] = $purePermsName;
		}

		return array_values(array_unique($ranks));
	}

	private function getRankSystemRankName(Player $player) : ?string {
		if ($this->rankSystem === null || !method_exists($this->rankSystem, "getSessionManager")) {
			return null;
		}

		$sessionManager = $this->rankSystem->getSessionManager();
		if (!is_object($sessionManager) || !method_exists($sessionManager, "get")) {
			return null;
		}

		$session = $sessionManager->get($player);
		if (!is_object($session) || !method_exists($session, "isInitialized") || !$session->isInitialized()) {
			return null;
		}
		if (!method_exists($session, "getHighestRank")) {
			return null;
		}

		$rank = $session->getHighestRank();
		if (!is_object($rank) || !method_exists($rank, "getName")) {
			return null;
		}

		$name = $rank->getName();
		return is_string($name) ? $name : null;
	}

	private function getPurePermsRankName(Player $player) : ?string {
		if ($this->purePerms === null || !method_exists($this->purePerms, "getUserDataMgr")) {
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
