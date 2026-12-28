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

namespace Newlandpe\AdvancedHomes\manager;

use poggit\libasynql\DataConnector;

final class DatabaseManager {

	private bool $initialized = false;

	public function __construct(private DataConnector $database) {}

	public function initialize(callable $onSuccess, callable $onError) : void {
		$this->database->executeGeneric("init", [], function() use ($onSuccess) : void {
			$this->initialized = true;
			$onSuccess();
		}, $onError);
	}

	public function isInitialized() : bool {
		return $this->initialized;
	}

	/** @param callable(array<int, array{home_name: string, x: float, y: float, z: float, world: string}>): void $onSuccess */
	public function getPlayerHomes(string $playerName, callable $onSuccess, callable $onError) : void {
		$this->database->executeSelect("get_player_homes", [
			"player_name" => strtolower($playerName),
		], static function(array $rows) use ($onSuccess) : void {
			$onSuccess($rows);
		}, $onError);
	}

	public function createHome(
		string $playerName,
		string $homeName,
		float $x,
		float $y,
		float $z,
		string $worldName,
		callable $onSuccess,
		callable $onError
	) : void {
		$this->database->executeInsert("create_home", [
			"player_name" => strtolower($playerName),
			"home_name" => $homeName,
			"x" => $x,
			"y" => $y,
			"z" => $z,
			"world" => $worldName,
		], static function(int $insertId, int $affectedRows) use ($onSuccess) : void {
			$onSuccess($insertId, $affectedRows);
		}, $onError);
	}

	public function deleteHome(string $playerName, string $homeName, callable $onSuccess, callable $onError) : void {
		$this->database->executeChange("delete_home", [
			"player_name" => strtolower($playerName),
			"home_name" => $homeName,
		], static function(int $affectedRows) use ($onSuccess) : void {
			$onSuccess($affectedRows > 0);
		}, $onError);
	}

	public function updateHome(
		string $playerName,
		string $homeName,
		float $x,
		float $y,
		float $z,
		string $worldName,
		callable $onSuccess,
		callable $onError
	) : void {
		$this->database->executeChange("update_home", [
			"player_name" => strtolower($playerName),
			"home_name" => $homeName,
			"x" => $x,
			"y" => $y,
			"z" => $z,
			"world" => $worldName,
		], static function(int $affectedRows) use ($onSuccess) : void {
			$onSuccess($affectedRows > 0);
		}, $onError);
	}

	public function close() : void {
		$this->initialized = false;
		$this->database->close();
	}
}
