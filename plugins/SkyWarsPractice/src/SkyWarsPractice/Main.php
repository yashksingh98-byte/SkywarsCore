<?php

namespace SkyWarsPractice;

use pocketmine\plugin\PluginBase;
use pocketmine\utils\Config;
use SkyWarsPractice\Commands\WorldCommand;
use SkyWarsPractice\Commands\ArenaCommand;
use SkyWarsPractice\Commands\KitCommand;
use SkyWarsPractice\Commands\KBEditorCommand;
use SkyWarsPractice\Commands\ForfeitCommand;
use SkyWarsPractice\Events\PlayerEventListener;
use SkyWarsPractice\Systems\DuelSystem;
use SkyWarsPractice\Systems\ArenaSystem;
use SkyWarsPractice\Systems\KitSystem;
use SkyWarsPractice\Systems\MatchSystem;
use SkyWarsPractice\Systems\ScoreboardSystem;
use SkyWarsPractice\Systems\CPSCounter;
use SkyWarsPractice\Systems\KnockbackSystem;

class Main extends PluginBase {
    
    private static Main $instance;
    private Config $arenaConfig;
    private Config $kitConfig;
    private Config $playerData;
    private Config $kbConfig;
    
    private DuelSystem $duelSystem;
    private ArenaSystem $arenaSystem;
    private KitSystem $kitSystem;
    private MatchSystem $matchSystem;
    private ScoreboardSystem $scoreboardSystem;
    private CPSCounter $cpsCounter;
    private KnockbackSystem $knockbackSystem;
    
    public function onEnable(): void {
        self::$instance = $this;
        
        $this->saveDefaultConfig();
        $this->initializeConfigs();
        $this->initializeSystems();
        $this->registerCommands();
        $this->registerEvents();
        
        $this->getLogger()->info("SkyWars Practice Core Enabled!");
    }
    
    private function initializeConfigs(): void {
        @mkdir($this->getDataFolder());
        
        $this->arenaConfig = new Config($this->getDataFolder() . "arenas.yml", Config::YAML);
        $this->kitConfig = new Config($this->getDataFolder() . "kits.yml", Config::YAML);
        $this->playerData = new Config($this->getDataFolder() . "players.yml", Config::YAML);
        $this->kbConfig = new Config($this->getDataFolder() . "knockback.yml", Config::YAML, [
            "horizontal" => 0.4,
            "vertical" => 0.4,
            "hit_cooldown" => 10
        ]);
    }
    
    private function initializeSystems(): void {
        $this->duelSystem = new DuelSystem($this);
        $this->arenaSystem = new ArenaSystem($this);
        $this->kitSystem = new KitSystem($this);
        $this->matchSystem = new MatchSystem($this);
        $this->scoreboardSystem = new ScoreboardSystem($this);
        $this->cpsCounter = new CPSCounter($this);
        $this->knockbackSystem = new KnockbackSystem($this);
    }
    
    private function registerCommands(): void {
        $this->getServer()->getCommandMap()->registerAll("skywars", [
            new WorldCommand($this),
            new ArenaCommand($this),
            new KitCommand($this),
            new KBEditorCommand($this),
            new ForfeitCommand($this)
        ]);
    }
    
    private function registerEvents(): void {
        $this->getServer()->getPluginManager()->registerEvents(new PlayerEventListener($this), $this);
    }
    
    public static function getInstance(): Main {
        return self::$instance;
    }
    
    public function getArenaConfig(): Config {
        return $this->arenaConfig;
    }
    
    public function getKitConfig(): Config {
        return $this->kitConfig;
    }
    
    public function getPlayerData(): Config {
        return $this->playerData;
    }
    
    public function getKBConfig(): Config {
        return $this->kbConfig;
    }
    
    public function getDuelSystem(): DuelSystem {
        return $this->duelSystem;
    }
    
    public function getArenaSystem(): ArenaSystem {
        return $this->arenaSystem;
    }
    
    public function getKitSystem(): KitSystem {
        return $this->kitSystem;
    }
    
    public function getMatchSystem(): MatchSystem {
        return $this->matchSystem;
    }
    
    public function getScoreboardSystem(): ScoreboardSystem {
        return $this->scoreboardSystem;
    }
    
    public function getCPSCounter(): CPSCounter {
        return $this->cpsCounter;
    }
    
    public function getKnockbackSystem(): KnockbackSystem {
        return $this->knockbackSystem;
    }
}
