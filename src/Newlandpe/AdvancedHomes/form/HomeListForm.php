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

namespace Newlandpe\AdvancedHomes\form;

use Closure;
use jojoe77777\FormAPI\SimpleForm;
use Newlandpe\AdvancedHomes\manager\ConfigManager;
use pocketmine\player\Player;

final class HomeListForm extends SimpleForm {

	/**
	 * @param array<int, array{home_name: string, x: float, y: float, z: float, world: string}> $homes
	 * @param Closure(Player, array{home_name: string, x: float, y: float, z: float, world: string}) : void $onSelect
	 */
	public function __construct(Player $player, array $homes, ConfigManager $config, Closure $onSelect) {
		parent::__construct(static function(Player $player, ?int $choice) use ($homes, $onSelect) : void {
			if ($choice !== null && isset($homes[$choice])) {
				$onSelect($player, $homes[$choice]);
			}
		});
		$this->setTitle($config->getFormText("home_title", $player));
		$this->setContent($config->getFormText("home_content", $player));
		$icon = ButtonIcon::fromString($config->getButtonIcon("home-list"));
		foreach ($homes as $home) {
			$this->addButton($home["home_name"], $icon->formApiType(), $icon->data());
		}
	}
}
