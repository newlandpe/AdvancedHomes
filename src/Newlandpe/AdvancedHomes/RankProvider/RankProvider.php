<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\RankProvider;

use pocketmine\player\Player;

interface RankProvider {

	/** @return list<string> Current rank first, followed by inherited ranks. */
	public function getRankNames(Player $player) : array;
}
