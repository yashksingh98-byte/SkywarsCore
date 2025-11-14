<?php

namespace SkyWarsPractice\Commands;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\player\GameMode;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use SkyWarsPractice\Main;

class KitCommand extends Command implements PluginOwned {
    
    private Main $plugin;
    
    public function __construct(Main $plugin) {
        parent::__construct("kit", "Create and manage kits");
        $this->setPermission("skywars.admin");
        $this->setUsage("/kit <gamemode>");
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
            $sender->sendMessage("§cUsage: /kit <gamemode>");
            return false;
        }
        
        $gamemode = strtolower($args[0]);
        $this->plugin->getKitSystem()->startKitEditing($sender, $gamemode);
        
        return true;
    }
    
    public function getOwningPlugin(): Plugin {
        return $this->plugin;
    }
}
