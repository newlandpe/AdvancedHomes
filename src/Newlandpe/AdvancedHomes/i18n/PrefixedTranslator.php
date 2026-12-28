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

namespace Newlandpe\AdvancedHomes\i18n;

use Newlandpe\Language\PluginTranslator;
use Newlandpe\Language\TranslatorInterface;
use pocketmine\command\CommandSender;
use function array_key_exists;

final class PrefixedTranslator implements TranslatorInterface {

	public function __construct(
		private readonly PluginTranslator $inner,
		private readonly string $prefixKey = "prefix"
	) {}

	/**
	 * @param array<string, mixed> $args
	 */
	public function translateFor(?CommandSender $sender, string $key, array $args = []) : string {
		if ($key !== $this->prefixKey && !array_key_exists($this->prefixKey, $args)) {
			$prefix = $this->inner->translateFor($sender, $this->prefixKey);
			if ($prefix === $this->prefixKey && !$this->inner->hasTranslation($this->inner->getDefaultLocale(), $this->prefixKey)) {
				$prefix = "";
			}
			$args[$this->prefixKey] = $prefix;
		}
		return $this->inner->translateFor($sender, $key, $args);
	}

	/**
	 * @param array<string, mixed> $args
	 */
	public function translate(string $locale, string $key, array $args = [], ?CommandSender $sender = null) : string {
		if ($key !== $this->prefixKey && !array_key_exists($this->prefixKey, $args)) {
			$hasPrefix = $this->inner->hasTranslation($locale, $this->prefixKey)
				|| $this->inner->hasTranslation($this->inner->getDefaultLocale(), $this->prefixKey);
			$args[$this->prefixKey] = $hasPrefix ? $this->inner->translate($locale, $this->prefixKey, [], $sender) : "";
		}
		return $this->inner->translate($locale, $key, $args, $sender);
	}

	/**
	 * @return string[]
	 */
	public function getLocales() : array {
		return $this->inner->getLocales();
	}

	public function hasLocale(string $locale) : bool {
		return $this->inner->hasLocale($locale);
	}

	public function getDefaultLocale() : string {
		return $this->inner->getDefaultLocale();
	}

	public function hasTranslation(string $locale, string $key) : bool {
		return $this->inner->hasTranslation($locale, $key);
	}
}
