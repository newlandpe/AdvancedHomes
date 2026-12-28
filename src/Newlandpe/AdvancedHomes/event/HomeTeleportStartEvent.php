<?php

/*
 *
 *     _       _                               _ _   _
 *    / \   __| |_   ____ _ _ __   ___ ___  __| | | | | ___  _ __ ___   ___  ___
 *   / _ \ / _` \ \ / / _` | '_ \ / __/ _ \/ _` | |_| |/ _ \| '_ ` _ \ / _ \/ __|
 *  / ___ \ (_| |\ V / (_| | | | | (_|  __/ (_| |  _  | (_) | | | | | |  __/\__ \
 * /_/   \_\__,_| \_/ \__,_|_| |_|\___\___|\__,_|_| |_|\___/|_| |_| |_|\___||___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the CSSM Unlimited License v2.0.
 *
 * This license permits unlimited use, modification, and distribution
 * for any purpose while maintaining authorship attribution.
 *
 * The software is provided "as is" without warranty of any kind.
 *
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 *
 */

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
