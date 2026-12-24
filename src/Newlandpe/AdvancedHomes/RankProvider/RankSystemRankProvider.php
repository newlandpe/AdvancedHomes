<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\RankProvider;

use pocketmine\player\Player;

final class RankSystemRankProvider implements RankProvider {

	public function __construct(private object $rankSystem) {
	}

	public function getName() : string {
		return "RankSystem";
	}

	public function getRankName(Player $player) : ?string {
		if (!method_exists($this->rankSystem, "getSessionManager")) {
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
}
