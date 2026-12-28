<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\Form;

use Closure;
use jojoe77777\FormAPI\CustomForm;
use Newlandpe\AdvancedHomes\Manager\ConfigManager;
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
