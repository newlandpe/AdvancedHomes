<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\event;

use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\player\Player;
use pocketmine\world\Position;

/** Called immediately before the player is teleported to a home. */
final class HomeTeleportEvent extends HomeEvent implements Cancellable {
	use CancellableTrait;

	public function __construct(
		Player $player,
		string $homeName,
		private Position $destination
	) {
		parent::__construct($player, $homeName);
	}

	public function getDestination() : Position {
		return $this->destination;
	}

	public function setDestination(Position $destination) : void {
		$this->destination = $destination;
	}
}
