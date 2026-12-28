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
use jojoe77777\FormAPI\CustomForm;
use Newlandpe\AdvancedHomes\manager\ConfigManager;
use pocketmine\player\Player;

final class SetHomeForm extends CustomForm {

	/** @param Closure(Player, string) : void $onSubmit */
	public function __construct(Player $player, ConfigManager $config, Closure $onSubmit) {
		parent::__construct(static function(Player $player, ?array $data) use ($onSubmit) : void {
			if ($data !== null) {
				$onSubmit($player, trim((string) ($data["home_name"] ?? "")));
			}
		});
		$this->setTitle($config->getFormText("set_title", $player));
		$this->addInput(
			$config->getFormText("set_input_text", $player),
			$config->getFormText("set_input_hint", $player),
			"",
			"home_name"
		);
	}
}
