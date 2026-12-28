<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\Form;

use Closure;
use jojoe77777\FormAPI\SimpleForm;
use Newlandpe\AdvancedHomes\Manager\ConfigManager;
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
		foreach ($homes as $home) {
			$this->addButton($home["home_name"]);
		}
	}
}
