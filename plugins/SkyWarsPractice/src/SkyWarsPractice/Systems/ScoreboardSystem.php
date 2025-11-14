<?php

namespace SkyWarsPractice\Systems;

use pocketmine\player\Player;
use pocketmine\network\mcpe\protocol\SetDisplayObjectivePacket;
use pocketmine\network\mcpe\protocol\SetScorePacket;
use pocketmine\network\mcpe\protocol\types\ScorePacketEntry;
use SkyWarsPractice\Main;

class ScoreboardSystem {
    
    private Main $plugin;
    private array $scoreboards = [];
    
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
    }
    
    public function updateScoreboard(Player $player): void {
        $this->removeScoreboard($player);
        
        if ($this->plugin->getMatchSystem()->isInMatch($player)) {
            $this->setMatchScoreboard($player);
        } else {
            $this->setLobbyScoreboard($player);
        }
    }
    
    private function setLobbyScoreboard(Player $player): void {
        $stats = $this->plugin->getMatchSystem()->getPlayerStats($player);
        $queueCount = $this->plugin->getMatchSystem()->getQueueCount();
        $serverName = $this->plugin->getConfig()->get("server-name", "Test");
        
        $lines = [
            "§7§m                    ",
            "§fPing: §a" . $player->getNetworkSession()->getPing() . "ms",
            "",
            "§fWins: §e" . $stats["wins"],
            "§fLosses: §c" . $stats["losses"],
            "",
            "§fIn Queue: §b" . $queueCount,
            "§7§m                    "
        ];
        
        $this->sendScoreboard($player, "§l§e{$serverName}", $lines);
    }
    
    private function setMatchScoreboard(Player $player): void {
        $opponent = $this->plugin->getMatchSystem()->getOpponent($player);
        
        $lines = [
            "§7§m                    ",
            "§f" . $player->getName(),
            "§7Ping: §a" . $player->getNetworkSession()->getPing() . "ms",
            "",
            "§f" . ($opponent !== null ? $opponent->getName() : "Unknown"),
            "§7Ping: §a" . ($opponent !== null ? $opponent->getNetworkSession()->getPing() . "ms" : "N/A"),
            "§7§m                    "
        ];
        
        $this->sendScoreboard($player, "§l§7Match", $lines);
    }
    
    private function sendScoreboard(Player $player, string $title, array $lines): void {
        $packet = new SetDisplayObjectivePacket();
        $packet->displaySlot = "sidebar";
        $packet->objectiveName = "objective";
        $packet->displayName = $title;
        $packet->criteriaName = "dummy";
        $packet->sortOrder = 0;
        $player->getNetworkSession()->sendDataPacket($packet);
        
        $entries = [];
        $lineNumber = count($lines);
        
        foreach ($lines as $line) {
            $entry = new ScorePacketEntry();
            $entry->objectiveName = "objective";
            $entry->type = ScorePacketEntry::TYPE_FAKE_PLAYER;
            $entry->customName = $line;
            $entry->score = $lineNumber;
            $entry->scoreboardId = $lineNumber;
            $entries[] = $entry;
            $lineNumber--;
        }
        
        $scorePacket = new SetScorePacket();
        $scorePacket->type = SetScorePacket::TYPE_CHANGE;
        $scorePacket->entries = $entries;
        $player->getNetworkSession()->sendDataPacket($scorePacket);
        
        $this->scoreboards[$player->getName()] = true;
    }
    
    private function removeScoreboard(Player $player): void {
        if (!isset($this->scoreboards[$player->getName()])) {
            return;
        }
        
        $packet = new SetDisplayObjectivePacket();
        $packet->displaySlot = "sidebar";
        $packet->objectiveName = "";
        $packet->displayName = "";
        $packet->criteriaName = "dummy";
        $packet->sortOrder = 0;
        $player->getNetworkSession()->sendDataPacket($packet);
        
        unset($this->scoreboards[$player->getName()]);
    }
}
