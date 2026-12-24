<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\RankProvider;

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
