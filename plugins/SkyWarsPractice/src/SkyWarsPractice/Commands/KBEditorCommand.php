<?php

namespace SkyWarsPractice\Commands;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use SkyWarsPractice\Main;
use SkyWarsPractice\Utils\FormAPI;

class KBEditorCommand extends Command implements PluginOwned {
    
    private Main $plugin;
    
    public function __construct(Main $plugin) {
        parent::__construct("kbeditor", "Edit knockback settings");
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
        
        $this->openKBEditorForm($sender);
        return true;
    }
    
    private function openKBEditorForm(Player $player): void {
        $config = $this->plugin->getKBConfig();
        
        $form = FormAPI::createCustomForm(function (Player $player, ?array $data) {
            if ($data === null) return;
            
            $horizontal = (float)$data[0];
            $vertical = (float)$data[1];
            $hitCooldown = (int)$data[2];
            
            $this->plugin->getKnockbackSystem()->setKnockback($horizontal, $vertical, $hitCooldown);
            $player->sendMessage("§aKnockback settings updated!");
            $player->sendMessage("§7Horizontal: §e{$horizontal}");
            $player->sendMessage("§7Vertical: §e{$vertical}");
            $player->sendMessage("§7Hit Cooldown: §e{$hitCooldown} ticks");
        });
        
        $form->setTitle("§l§cKnockback Editor");
        $form->addInput("§7Horizontal Knockback", "0.4", (string)$config->get("horizontal", 0.4));
        $form->addInput("§7Vertical Knockback", "0.4", (string)$config->get("vertical", 0.4));
        $form->addInput("§7Hit Cooldown (ticks)", "10", (string)$config->get("hit_cooldown", 10));
        
        $player->sendForm($form);
    }
    
    public function getOwningPlugin(): Plugin {
        return $this->plugin;
    }
}
