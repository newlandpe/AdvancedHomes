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

namespace Newlandpe\AdvancedHomes\rank;

use pocketmine\player\Player;

interface RankProvider {

	/** @return list<string> Current rank first, followed by inherited ranks. */
	public function getRankNames(Player $player) : array;
}
