<?php

namespace SkyWarsPractice\Commands;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use SkyWarsPractice\Main;

class ArenaCommand extends Command implements PluginOwned {
    
    private Main $plugin;
    
    public function __construct(Main $plugin) {
        parent::__construct("arena", "Set arena spawn points");
        $this->setPermission("skywars.admin");
        $this->setUsage("/arena <set|player1|player2>");
        $this->plugin = $plugin;
    }
    
    public function execute(CommandSender $sender, string $commandLabel, array $args): bool {
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cThis command can only be used in-game!");
            return false;
        }
        
        if (!$sender->hasPermission("skywars.admin")) {
            $sender->sendMessage("§cYou don't have permission to use this command!");
            return false;
        }
        
        if (count($args) < 1) {
            $sender->sendMessage("§cUsage: /arena <set|player1|player2>");
            return false;
        }
        
        $subCommand = strtolower($args[0]);
        
        switch ($subCommand) {
            case "set":
                $this->plugin->getArenaSystem()->setSettingArena($sender);
                $sender->sendMessage("§aArena setting mode enabled! Use /arena player1 and /arena player2 to set spawn points.");
                break;
                
            case "player1":
                $this->plugin->getArenaSystem()->setPlayer1Spawn($sender);
                break;
                
            case "player2":
                $this->plugin->getArenaSystem()->setPlayer2Spawn($sender);
                break;
                
            default:
                $sender->sendMessage("§cUsage: /arena <set|player1|player2>");
                break;
        }
        
        return true;
    }
    
    public function getOwningPlugin(): Plugin {
        return $this->plugin;
    }
}
