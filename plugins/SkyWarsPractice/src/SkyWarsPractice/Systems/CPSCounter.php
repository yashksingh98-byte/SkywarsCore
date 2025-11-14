<?php

namespace SkyWarsPractice\Systems;

use pocketmine\player\Player;
use pocketmine\network\mcpe\protocol\SetTitlePacket;
use SkyWarsPractice\Main;

class CPSCounter {
    
    private Main $plugin;
    private array $clicks = [];
    
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
    }
    
    public function addClick(Player $player): void {
        $name = $player->getName();
        $time = microtime(true);
        
        if (!isset($this->clicks[$name])) {
            $this->clicks[$name] = [];
        }
        
        $this->clicks[$name][] = $time;
        
        $this->clicks[$name] = array_filter($this->clicks[$name], function($clickTime) use ($time) {
            return ($time - $clickTime) <= 1.0;
        });
        
        $this->updateCPSDisplay($player);
    }
    
    public function getCPS(Player $player): int {
        $name = $player->getName();
        
        if (!isset($this->clicks[$name])) {
            return 0;
        }
        
        $time = microtime(true);
        $this->clicks[$name] = array_filter($this->clicks[$name], function($clickTime) use ($time) {
            return ($time - $clickTime) <= 1.0;
        });
        
        return count($this->clicks[$name]);
    }
    
    private function updateCPSDisplay(Player $player): void {
        $cps = $this->getCPS($player);
        
        $packet = SetTitlePacket::actionbar("§aCPS: §e{$cps}");
        $player->getNetworkSession()->sendDataPacket($packet);
    }
    
    public function clearClicks(Player $player): void {
        unset($this->clicks[$player->getName()]);
    }
}
