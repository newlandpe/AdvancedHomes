<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\event;

use pocketmine\event\player\PlayerEvent;
use pocketmine\player\Player;

/** Base event for all AdvancedHomes player events. */
abstract class HomeEvent extends PlayerEvent {

	public function __construct(
		Player $player,
		private string $homeName
	) {
		$this->player = $player;
	}

	public function getHomeName() : string {
		return $this->homeName;
	}
}
