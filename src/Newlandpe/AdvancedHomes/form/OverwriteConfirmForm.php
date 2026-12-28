<?php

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
