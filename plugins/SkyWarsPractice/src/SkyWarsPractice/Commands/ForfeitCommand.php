<?php

namespace SkyWarsPractice\Commands;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use SkyWarsPractice\Main;

class ForfeitCommand extends Command implements PluginOwned {
    
    private Main $plugin;
    
    public function __construct(Main $plugin) {
        parent::__construct("ff", "Forfeit current match", null, ["forfeit"]);
        $this->setPermission("skywars.player");
        $this->plugin = $plugin;
    }
    
    public function execute(CommandSender $sender, string $commandLabel, array $args): bool {
        if (!$sender instanceof Player) {
            $sender->sendMessage("§cThis command can only be used in-game!");
            return false;
        }
        
        $matchSystem = $this->plugin->getMatchSystem();
        
        if (!$matchSystem->isInMatch($sender)) {
            $sender->sendMessage("§cYou are not in a match!");
            return false;
        }
        
        $matchSystem->forfeitMatch($sender);
        return true;
    }
    
    public function getOwningPlugin(): Plugin {
        return $this->plugin;
    }
}
