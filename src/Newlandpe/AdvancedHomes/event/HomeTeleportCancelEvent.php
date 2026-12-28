<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\event;

use pocketmine\player\Player;

/** Called when an active home teleport countdown is cancelled. */
final class HomeTeleportCancelEvent extends HomeEvent {

	public const REASON_QUIT = "quit";
	public const REASON_CANCELLED = "cancelled";
	public const REASON_SHUTDOWN = "shutdown";

	public function __construct(
		Player $player,
		string $homeName,
		private string $reason
	) {
		parent::__construct($player, $homeName);
	}

	public function getReason() : string {
		return $this->reason;
	}
}
