<?php

namespace SkyWarsPractice\Commands;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use SkyWarsPractice\Main;
use SkyWarsPractice\Utils\FormAPI;

class WorldCommand extends Command implements PluginOwned {
    
    private Main $plugin;
    
    public function __construct(Main $plugin) {
        parent::__construct("world", "Teleport to different worlds");
        $this->setPermission("skywars.admin");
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
        
        $this->openWorldSelectionForm($sender);
        return true;
    }
    
    private function openWorldSelectionForm(Player $player): void {
        $form = FormAPI::createSimpleForm(function (Player $player, ?int $data) {
            if ($data === null) return;
            
            $worlds = [];
            $worldManager = $this->plugin->getServer()->getWorldManager();
            
            foreach (scandir($this->plugin->getServer()->getDataPath() . "worlds") as $file) {
                if ($file === "." || $file === "..") continue;
                if (is_dir($this->plugin->getServer()->getDataPath() . "worlds/" . $file)) {
                    $worlds[] = $file;
                }
            }
            
            if (!isset($worlds[$data])) return;
            
            $worldName = $worlds[$data];
            
            if (!$worldManager->isWorldLoaded($worldName)) {
                $worldManager->loadWorld($worldName);
            }
            
            $world = $worldManager->getWorldByName($worldName);
            if ($world !== null) {
                $player->teleport($world->getSpawnLocation());
                $player->sendMessage("§aTeleported to world: §e{$worldName}");
            } else {
                $player->sendMessage("§cFailed to load world: {$worldName}");
            }
        });
        
        $form->setTitle("§l§bWorld Teleporter");
        $form->setContent("§7Select a world to teleport to:");
        
        foreach (scandir($this->plugin->getServer()->getDataPath() . "worlds") as $file) {
            if ($file === "." || $file === "..") continue;
            if (is_dir($this->plugin->getServer()->getDataPath() . "worlds/" . $file)) {
                $form->addButton("§a{$file}\n§7Click to teleport");
            }
        }
        
        $player->sendForm($form);
    }
    
    public function getOwningPlugin(): Plugin {
        return $this->plugin;
    }
}
