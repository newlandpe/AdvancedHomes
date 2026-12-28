<?php

declare(strict_types=1);

namespace Newlandpe\AdvancedHomes\Manager;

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

	/** @var array<string, array{handler: TaskHandler, bar: BossBar}> */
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

		$countdown = $this->config->getTeleportCountdownSeconds();
		$bar = (new BossBar(
			$this->config->getMessage("teleport_countdown", $player, ["home_name" => $homeName, "seconds" => (string) $countdown]),
			1.0,
			BossBarColor::PINK
		))->showTo($player);

		$secondsLeft = $countdown;
		$handler = $this->plugin->getScheduler()->scheduleRepeatingTask(new ClosureTask(function() use (
			$player,
			$key,
			$homeName,
			$x,
			$y,
			$z,
			$world,
			$bar,
			&$secondsLeft
		) : void {
			if (!$player->isConnected()) {
				$this->cancelTeleport($key);
				return;
			}

			--$secondsLeft;
			if ($secondsLeft <= 0) {
				$player->teleport(new Position($x, $y, $z, $world));
				$player->sendMessage($this->config->getMessage("teleport_success", $player, ["home_name" => $homeName]));
				$this->cancelTeleport($key);
				return;
			}

			$bar->setTitle($this->config->getMessage("teleport_countdown", $player, [
				"home_name" => $homeName,
				"seconds" => (string) $secondsLeft,
			]));
			$bar->setProgress($secondsLeft / max(1, $this->config->getTeleportCountdownSeconds()));
		}), 20);

		$this->teleports[$key] = ["handler" => $handler, "bar" => $bar];
	}

	public function cancelAll() : void {
		foreach (array_keys($this->teleports) as $playerName) {
			$this->cancelTeleport($playerName);
		}
	}

	public function onPlayerQuit(PlayerQuitEvent $event) : void {
		$this->cancelTeleport(strtolower($event->getPlayer()->getName()));
	}

	private function cancelTeleport(string $playerName) : void {
		$teleport = $this->teleports[$playerName] ?? null;
		if ($teleport === null) {
			return;
		}

		$teleport["handler"]->cancel();
		$teleport["bar"]->hideFromAll();
		unset($this->teleports[$playerName]);
	}
}
