<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\event;

use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

/** Called before a home is deleted. */
final class HomeDeleteEvent extends HomeEvent implements Cancellable {
	use CancellableTrait;

	public function __construct(
		Player $player,
		string $homeName,
		private Vector3 $position,
		private string $worldName
	) {
		parent::__construct($player, $homeName);
	}

	public function getPosition() : Vector3 {
		return $this->position;
	}

	public function getWorldName() : string {
		return $this->worldName;
	}
}
