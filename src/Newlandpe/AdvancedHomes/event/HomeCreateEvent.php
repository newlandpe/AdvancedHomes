<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\event;

use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\player\Player;
use pocketmine\world\Position;

/** Called before a new home is saved. */
final class HomeCreateEvent extends HomeEvent implements Cancellable {
	use CancellableTrait;

	public function __construct(
		Player $player,
		string $homeName,
		private Position $position
	) {
		parent::__construct($player, $homeName);
	}

	public function getPosition() : Position {
		return $this->position;
	}

	public function setPosition(Position $position) : void {
		$this->position = $position;
	}
}
