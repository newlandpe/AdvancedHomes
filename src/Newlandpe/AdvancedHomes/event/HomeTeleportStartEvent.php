<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\event;

use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\player\Player;
use pocketmine\world\Position;

/** Called before a home teleport countdown begins. */
final class HomeTeleportStartEvent extends HomeEvent implements Cancellable {
	use CancellableTrait;

	private int $countdownSeconds;

	public function __construct(
		Player $player,
		string $homeName,
		private Position $destination,
		int $countdownSeconds
	) {
		parent::__construct($player, $homeName);
		$this->countdownSeconds = max(0, $countdownSeconds);
	}

	public function getDestination() : Position {
		return $this->destination;
	}

	public function setDestination(Position $destination) : void {
		$this->destination = $destination;
	}

	public function getCountdownSeconds() : int {
		return $this->countdownSeconds;
	}

	public function setCountdownSeconds(int $countdownSeconds) : void {
		$this->countdownSeconds = max(0, $countdownSeconds);
	}
}
