<?php

namespace SkyWarsPractice\Systems;

use pocketmine\player\Player;
use pocketmine\world\Position;
use SkyWarsPractice\Main;

class ArenaSystem {
    
    private Main $plugin;
    private array $settingArena = [];
    
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
    }
    
    public function setSettingArena(Player $player): void {
        $worldName = $player->getWorld()->getFolderName();
        $this->settingArena[$player->getName()] = $worldName;
    }
    
    public function setPlayer1Spawn(Player $player): void {
        if (!isset($this->settingArena[$player->getName()])) {
            $player->sendMessage("§cUse /arena set first!");
            return;
        }
        
        $worldName = $this->settingArena[$player->getName()];
        $pos = $player->getPosition();
        
        $config = $this->plugin->getArenaConfig();
        $arenas = $config->get("arenas", []);
        
        if (!isset($arenas[$worldName])) {
            $arenas[$worldName] = [];
        }
        
        $arenas[$worldName]["player1"] = [
            "x" => $pos->getX(),
            "y" => $pos->getY(),
            "z" => $pos->getZ(),
            "yaw" => $player->getLocation()->getYaw(),
            "pitch" => $player->getLocation()->getPitch()
        ];
        
        $config->set("arenas", $arenas);
        $config->save();
        
        $player->sendMessage("§aPlayer 1 spawn point set for arena: §e{$worldName}");
    }
    
    public function setPlayer2Spawn(Player $player): void {
        if (!isset($this->settingArena[$player->getName()])) {
            $player->sendMessage("§cUse /arena set first!");
            return;
        }
        
        $worldName = $this->settingArena[$player->getName()];
        $pos = $player->getPosition();
        
        $config = $this->plugin->getArenaConfig();
        $arenas = $config->get("arenas", []);
        
        if (!isset($arenas[$worldName])) {
            $arenas[$worldName] = [];
        }
        
        $arenas[$worldName]["player2"] = [
            "x" => $pos->getX(),
            "y" => $pos->getY(),
            "z" => $pos->getZ(),
            "yaw" => $player->getLocation()->getYaw(),
            "pitch" => $player->getLocation()->getPitch()
        ];
        
        $config->set("arenas", $arenas);
        $config->save();
        
        $player->sendMessage("§aPlayer 2 spawn point set for arena: §e{$worldName}");
        $player->sendMessage("§7Arena setup complete! Players can now duel in this arena.");
    }
    
    public function getArenaSpawn(string $worldName, int $playerNum): ?array {
        $config = $this->plugin->getArenaConfig();
        $arenas = $config->get("arenas", []);
        
        if (!isset($arenas[$worldName])) {
            return null;
        }
        
        $key = "player" . $playerNum;
        return $arenas[$worldName][$key] ?? null;
    }
    
    public function hasArena(string $worldName): bool {
        $config = $this->plugin->getArenaConfig();
        $arenas = $config->get("arenas", []);
        
        return isset($arenas[$worldName]) && 
               isset($arenas[$worldName]["player1"]) && 
               isset($arenas[$worldName]["player2"]);
    }
}
