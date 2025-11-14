<?php

namespace SkyWarsPractice\Systems;

use pocketmine\player\Player;
use pocketmine\world\World;
use pocketmine\scheduler\ClosureTask;
use SkyWarsPractice\Main;

class MatchSystem {
    
    private Main $plugin;
    private array $activeMatches = [];
    private array $playerMatches = [];
    private array $queue = [];
    
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
    }
    
    public function startMatch(Player $player1, Player $player2): void {
        $arenaConfig = $this->plugin->getArenaConfig();
        $arenas = $arenaConfig->get("arenas", []);
        
        if (empty($arenas)) {
            $player1->sendMessage("§cNo arenas configured!");
            $player2->sendMessage("§cNo arenas configured!");
            return;
        }
        
        $arenaName = array_key_first($arenas);
        $matchId = uniqid("match_");
        
        $this->activeMatches[$matchId] = [
            "player1" => $player1->getName(),
            "player2" => $player2->getName(),
            "arena" => $arenaName,
            "started" => false
        ];
        
        $this->playerMatches[$player1->getName()] = $matchId;
        $this->playerMatches[$player2->getName()] = $matchId;
        
        $this->startCountdown($player1, $player2, $matchId, $arenaName);
    }
    
    private function startCountdown(Player $player1, Player $player2, string $matchId, string $arenaName): void {
        $countdown = 5;
        $taskHandler = null;
        
        $taskHandler = $this->plugin->getScheduler()->scheduleRepeatingTask(new ClosureTask(
            function() use (&$countdown, $player1, $player2, $matchId, $arenaName, &$taskHandler): void {
                if ($countdown > 0) {
                    $player1->sendMessage("§eMatch starting in §c{$countdown}§e...");
                    $player2->sendMessage("§eMatch starting in §c{$countdown}§e...");
                    $countdown--;
                } else {
                    $this->teleportToArena($player1, $player2, $matchId, $arenaName);
                    if ($taskHandler !== null) {
                        $taskHandler->cancel();
                    }
                }
            }
        ), 20);
    }
    
    private function teleportToArena(Player $player1, Player $player2, string $matchId, string $arenaName): void {
        $worldManager = $this->plugin->getServer()->getWorldManager();
        
        if (!$worldManager->isWorldLoaded($arenaName)) {
            $worldManager->loadWorld($arenaName);
        }
        
        $world = $worldManager->getWorldByName($arenaName);
        if ($world === null) {
            $player1->sendMessage("§cFailed to load arena!");
            $player2->sendMessage("§cFailed to load arena!");
            return;
        }
        
        $spawn1 = $this->plugin->getArenaSystem()->getArenaSpawn($arenaName, 1);
        $spawn2 = $this->plugin->getArenaSystem()->getArenaSpawn($arenaName, 2);
        
        if ($spawn1 === null || $spawn2 === null) {
            $player1->sendMessage("§cArena spawn points not configured!");
            $player2->sendMessage("§cArena spawn points not configured!");
            return;
        }
        
        $player1->teleport($world->getSpawnLocation()->add($spawn1["x"], $spawn1["y"], $spawn1["z"]));
        $player2->teleport($world->getSpawnLocation()->add($spawn2["x"], $spawn2["y"], $spawn2["z"]));
        
        $this->plugin->getKitSystem()->giveKit($player1, "skywars");
        $this->plugin->getKitSystem()->giveKit($player2, "skywars");
        
        $player1->setHealth($player1->getMaxHealth());
        $player2->setHealth($player2->getMaxHealth());
        
        $this->activeMatches[$matchId]["started"] = true;
        
        $player1->sendMessage("§aMatch started against §e" . $player2->getName());
        $player2->sendMessage("§aMatch started against §e" . $player1->getName());
    }
    
    public function endMatch(Player $winner, Player $loser, string $matchId): void {
        if (!isset($this->activeMatches[$matchId])) {
            return;
        }
        
        $winner->sendMessage("§aYou won the match!");
        $loser->sendMessage("§cYou lost the match!");
        
        $this->updatePlayerStats($winner, true);
        $this->updatePlayerStats($loser, false);
        
        $this->teleportToLobby($winner);
        $this->teleportToLobby($loser);
        
        unset($this->activeMatches[$matchId]);
        unset($this->playerMatches[$winner->getName()]);
        unset($this->playerMatches[$loser->getName()]);
    }
    
    public function forfeitMatch(Player $player): void {
        if (!isset($this->playerMatches[$player->getName()])) {
            return;
        }
        
        $matchId = $this->playerMatches[$player->getName()];
        $match = $this->activeMatches[$matchId];
        
        $opponent = $match["player1"] === $player->getName() ? 
                   $this->plugin->getServer()->getPlayerExact($match["player2"]) : 
                   $this->plugin->getServer()->getPlayerExact($match["player1"]);
        
        $player->sendMessage("§cYou forfeited the match!");
        
        if ($opponent !== null) {
            $this->endMatch($opponent, $player, $matchId);
        } else {
            $this->teleportToLobby($player);
            unset($this->activeMatches[$matchId]);
            unset($this->playerMatches[$player->getName()]);
        }
    }
    
    public function isInMatch(Player $player): bool {
        return isset($this->playerMatches[$player->getName()]);
    }
    
    private function teleportToLobby(Player $player): void {
        $worldManager = $this->plugin->getServer()->getWorldManager();
        $lobbyWorld = $worldManager->getDefaultWorld();
        
        if ($lobbyWorld !== null) {
            $player->teleport($lobbyWorld->getSpawnLocation());
            $this->giveLobbyItems($player);
        }
    }
    
    public function giveLobbyItems(Player $player): void {
        $player->getInventory()->clearAll();
        $player->getArmorInventory()->clearAll();
        
        $sword = \pocketmine\item\VanillaItems::IRON_SWORD();
        $sword->setCustomName("§6Duel Menu §7(Right Click)");
        
        $compass = \pocketmine\item\VanillaItems::COMPASS();
        $compass->setCustomName("§bKit Manager §7(Right Click)");
        
        $player->getInventory()->setItem(0, $sword);
        $player->getInventory()->setItem(4, $compass);
    }
    
    public function getActiveMatches(): array {
        return $this->activeMatches;
    }
    
    private function updatePlayerStats(Player $player, bool $won): void {
        $config = $this->plugin->getPlayerData();
        $stats = $config->get($player->getName(), ["wins" => 0, "losses" => 0]);
        
        if ($won) {
            $stats["wins"]++;
        } else {
            $stats["losses"]++;
        }
        
        $config->set($player->getName(), $stats);
        $config->save();
    }
    
    public function getPlayerStats(Player $player): array {
        $config = $this->plugin->getPlayerData();
        return $config->get($player->getName(), ["wins" => 0, "losses" => 0]);
    }
    
    public function getOpponent(Player $player): ?Player {
        if (!isset($this->playerMatches[$player->getName()])) {
            return null;
        }
        
        $matchId = $this->playerMatches[$player->getName()];
        $match = $this->activeMatches[$matchId];
        
        $opponentName = $match["player1"] === $player->getName() ? $match["player2"] : $match["player1"];
        return $this->plugin->getServer()->getPlayerExact($opponentName);
    }
    
    public function joinQueue(Player $player): void {
        if (!in_array($player->getName(), $this->queue) && !$this->isInMatch($player)) {
            $this->queue[] = $player->getName();
            $player->sendMessage("§aYou joined the queue! Position: §e" . count($this->queue));
        }
    }
    
    public function leaveQueue(Player $player): void {
        $key = array_search($player->getName(), $this->queue);
        if ($key !== false) {
            unset($this->queue[$key]);
            $this->queue = array_values($this->queue);
            $player->sendMessage("§cYou left the queue!");
        }
    }
    
    public function getQueueCount(): int {
        return count($this->queue);
    }
    
    public function isInQueue(Player $player): bool {
        return in_array($player->getName(), $this->queue);
    }
}
