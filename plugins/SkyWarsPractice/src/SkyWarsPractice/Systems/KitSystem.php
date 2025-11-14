<?php

namespace SkyWarsPractice\Systems;

use pocketmine\player\Player;
use pocketmine\player\GameMode;
use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
use pocketmine\utils\TextFormat;
use SkyWarsPractice\Main;

class KitSystem {
    
    private Main $plugin;
    private array $editingKit = [];
    private array $previousGameMode = [];
    
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
    }
    
    public function startKitEditing(Player $player, string $gamemode): void {
        $this->editingKit[$player->getName()] = $gamemode;
        $this->previousGameMode[$player->getName()] = $player->getGamemode();
        
        $player->setGamemode(GameMode::CREATIVE());
        $player->getInventory()->clearAll();
        $player->getArmorInventory()->clearAll();
        
        $player->sendMessage("§aKit editing mode enabled for: §e{$gamemode}");
        $player->sendMessage("§7Set up your kit and type §e'save' §7in chat when done!");
    }
    
    public function isEditingKit(Player $player): bool {
        return isset($this->editingKit[$player->getName()]);
    }
    
    public function saveKit(Player $player): void {
        if (!$this->isEditingKit($player)) {
            return;
        }
        
        $gamemode = $this->editingKit[$player->getName()];
        $items = [];
        $armor = [];
        
        foreach ($player->getInventory()->getContents() as $slot => $item) {
            $items[$slot] = $this->serializeItem($item);
        }
        
        foreach ($player->getArmorInventory()->getContents() as $slot => $item) {
            $armor[$slot] = $this->serializeItem($item);
        }
        
        $config = $this->plugin->getKitConfig();
        $kits = $config->get("kits", []);
        
        $kits[$gamemode] = [
            "items" => $items,
            "armor" => $armor
        ];
        
        $config->set("kits", $kits);
        $config->save();
        
        $previousMode = $this->previousGameMode[$player->getName()] ?? GameMode::SURVIVAL();
        $player->setGamemode($previousMode);
        
        $player->sendMessage("§aKit saved for gamemode: §e{$gamemode}");
        
        unset($this->editingKit[$player->getName()]);
        unset($this->previousGameMode[$player->getName()]);
    }
    
    public function giveKit(Player $player, string $gamemode): void {
        $config = $this->plugin->getKitConfig();
        $kits = $config->get("kits", []);
        
        if (!isset($kits[$gamemode])) {
            return;
        }
        
        $player->getInventory()->clearAll();
        $player->getArmorInventory()->clearAll();
        
        if (isset($kits[$gamemode]["items"])) {
            foreach ($kits[$gamemode]["items"] as $slot => $itemData) {
                $item = $this->deserializeItem($itemData);
                if ($item !== null) {
                    $player->getInventory()->setItem((int)$slot, $item);
                }
            }
        }
        
        if (isset($kits[$gamemode]["armor"])) {
            foreach ($kits[$gamemode]["armor"] as $slot => $itemData) {
                $item = $this->deserializeItem($itemData);
                if ($item !== null) {
                    $player->getArmorInventory()->setItem((int)$slot, $item);
                }
            }
        }
    }
    
    private function serializeItem(Item $item): array {
        return [
            "id" => $item->getTypeId(),
            "count" => $item->getCount(),
            "name" => $item->hasCustomName() ? $item->getCustomName() : null
        ];
    }
    
    private function deserializeItem(array $data): ?Item {
        $item = Item::get($data["id"], 0, $data["count"]);
        if (isset($data["name"]) && $data["name"] !== null) {
            $item->setCustomName($data["name"]);
        }
        return $item;
    }
    
    public function openKitManager(Player $player): void {
        $config = $this->plugin->getKitConfig();
        $kits = $config->get("kits", []);
        
        $player->sendMessage("§aAvailable kits: §e" . implode(", ", array_keys($kits)));
    }
}
