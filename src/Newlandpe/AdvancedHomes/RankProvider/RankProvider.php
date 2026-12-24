<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\RankProvider;

use pocketmine\player\Player;

interface RankProvider {

	public function getRankName(Player $player) : ?string;
}
