<?php

declare(strict_types=1);

namespace ChernegaSergiy\AdvancedHomes;

use Newlandpe\Language\LanguageLoader;
use Newlandpe\Language\PluginTranslator;
use pocketmine\plugin\PluginBase;

final class Main extends PluginBase {

	private PluginTranslator $translator;

	protected function onEnable() : void {
		$this->saveDefaultConfig();
		$this->saveResource("locales/en_US.yml");
		$this->saveResource("locales/ru_RU.yml");

		$this->translator = PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "locales",
			defaultLocale: (string) $this->getConfig()->get("language", "en_US")
		);

		$this->getLogger()->info($this->translator->translate("en_US", "messages.on_enable"));
	}

	public function getTranslator() : PluginTranslator {
		return $this->translator;
	}
}
