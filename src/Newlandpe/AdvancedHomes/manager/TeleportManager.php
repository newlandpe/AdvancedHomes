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

use Newlandpe\AdvancedHomes\event\HomeTeleportCancelEvent;
use Newlandpe\AdvancedHomes\event\HomeTeleportEvent;
use Newlandpe\AdvancedHomes\event\HomeTeleportStartEvent;
use Newlandpe\AdvancedHomes\Main;
use Newlandpe\BossBar\BossBar;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\network\mcpe\protocol\types\BossBarColor;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskHandler;
use pocketmine\world\Position;

final class TeleportManager implements Listener {

	/** @var array<string, array{player: Player, homeName: string, handler: TaskHandler, bar: BossBar}> */
	private array $teleports = [];

	public function __construct(private Main $plugin, private ConfigManager $config) {}

	public function isTeleporting(string $playerName) : bool {
		return isset($this->teleports[strtolower($playerName)]);
	}

	public function startTeleportCountdown(Player $player, string $homeName, float $x, float $y, float $z, string $worldName) : void {
		$key = strtolower($player->getName());
		if ($this->isTeleporting($key)) {
			$player->sendMessage($this->config->getMessage("teleport_in_progress", $player));
			return;
		}

		$worldManager = $this->plugin->getServer()->getWorldManager();
		$world = $worldManager->getWorldByName($worldName);
		if ($world === null && $worldManager->loadWorld($worldName)) {
			$world = $worldManager->getWorldByName($worldName);
		}
		if ($world === null) {
			$player->sendMessage($this->config->getMessage("world_not_found", $player, ["world" => $worldName]));
			return;
		}

		$destination = new Position($x, $y, $z, $world);
		$startEvent = new HomeTeleportStartEvent($player, $homeName, $destination, $this->config->getTeleportCountdownSeconds());
		$startEvent->call();
		if ($startEvent->isCancelled()) {
			return;
		}

		$destination = $startEvent->getDestination();
		$countdown = $startEvent->getCountdownSeconds();
		if ($countdown <= 0) {
			$this->executeTeleport($player, $homeName, $destination);
			return;
		}

		$bar = (new BossBar(
			$this->config->getMessage("teleport_countdown", $player, ["home_name" => $homeName, "seconds" => (string) $countdown]),
			1.0,
			BossBarColor::PINK
		))->showTo($player);

		$totalSeconds = $countdown;
		$secondsLeft = $countdown;
		$handler = $this->plugin->getScheduler()->scheduleRepeatingTask(new ClosureTask(function() use (
			$player,
			$key,
			$homeName,
			$destination,
			$bar,
			$totalSeconds,
			&$secondsLeft
		) : void {
			if (!$player->isConnected()) {
				$this->cancelTeleport($key, HomeTeleportCancelEvent::REASON_QUIT);
				return;
			}

			--$secondsLeft;
			if ($secondsLeft <= 0) {
				$this->clearTeleport($key);
				if (!$this->executeTeleport($player, $homeName, $destination)) {
					(new HomeTeleportCancelEvent($player, $homeName, HomeTeleportCancelEvent::REASON_CANCELLED))->call();
				}
				return;
			}

			$bar->setTitle($this->config->getMessage("teleport_countdown", $player, [
				"home_name" => $homeName,
				"seconds" => (string) $secondsLeft,
			]));
			$bar->setProgress($secondsLeft / $totalSeconds);
		}), 20);

		$this->teleports[$key] = [
			"player" => $player,
			"homeName" => $homeName,
			"handler" => $handler,
			"bar" => $bar,
		];
	}

	public function cancelAll() : void {
		foreach (array_keys($this->teleports) as $playerName) {
			$this->cancelTeleport($playerName, HomeTeleportCancelEvent::REASON_SHUTDOWN);
		}
	}

	public function onPlayerQuit(PlayerQuitEvent $event) : void {
		$this->cancelTeleport($event->getPlayer()->getName(), HomeTeleportCancelEvent::REASON_QUIT);
	}

	public function cancelTeleport(string $playerName, string $reason = HomeTeleportCancelEvent::REASON_CANCELLED) : bool {
		$teleport = $this->clearTeleport(strtolower($playerName));
		if ($teleport === null) {
			return false;
		}

		(new HomeTeleportCancelEvent($teleport["player"], $teleport["homeName"], $reason))->call();
		return true;
	}

	private function executeTeleport(Player $player, string $homeName, Position $destination) : bool {
		$event = new HomeTeleportEvent($player, $homeName, $destination);
		$event->call();
		if ($event->isCancelled()) {
			return false;
		}

		$player->teleport($event->getDestination());
		$player->sendMessage($this->config->getMessage("teleport_success", $player, ["home_name" => $homeName]));
		return true;
	}

	/** @return array{player: Player, homeName: string, handler: TaskHandler, bar: BossBar}|null */
	private function clearTeleport(string $key) : ?array {
		$teleport = $this->teleports[$key] ?? null;
		if ($teleport === null) {
			return null;
		}

		$teleport["handler"]->cancel();
		$teleport["bar"]->hideFromAll();
		unset($this->teleports[$key]);
		return $teleport;
	}
}
