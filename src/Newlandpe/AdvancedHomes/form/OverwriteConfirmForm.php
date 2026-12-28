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
use jojoe77777\FormAPI\ModalForm;
use Newlandpe\AdvancedHomes\manager\ConfigManager;
use pocketmine\player\Player;

final class OverwriteConfirmForm extends ModalForm {

	/** @param Closure(Player, bool) : void $onAnswer */
	public function __construct(Player $player, string $homeName, ConfigManager $config, Closure $onAnswer) {
		parent::__construct($onAnswer);
		$this->setTitle($config->getFormText("overwrite_title", $player));
		$this->setContent($config->getFormText("overwrite_content", $player, ["home_name" => $homeName]));
		$this->setButton1($config->getFormText("overwrite_confirm", $player));
		$this->setButton2($config->getFormText("overwrite_cancel", $player));
	}

	/** @param mixed $data */
	public function handleResponse(Player $player, $data) : void {
		//a closed window sends null, which ModalForm rejects with a critical error
		if ($data !== null) {
			parent::handleResponse($player, $data);
		}
	}
}
