<?php

namespace SkyWarsPractice\Events;

use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\player\Player;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\sound\XpLevelUpSound;
use SkyWarsPractice\Main;
use SkyWarsPractice\Utils\FormAPI;

class PlayerEventListener implements Listener {
    
    private Main $plugin;
    private array $redstoneMined = [];
    
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
    }
    
    public function onJoin(PlayerJoinEvent $event): void {
        $player = $event->getPlayer();
        
        $this->plugin->getMatchSystem()->giveLobbyItems($player);
        $this->plugin->getScoreboardSystem()->updateScoreboard($player);
        
        $player->sendMessage("§aWelcome to §eSkyWars Practice§a!");
        $player->sendMessage("§7Use the sword to send duel requests!");
    }
    
    public function onQuit(PlayerQuitEvent $event): void {
        $player = $event->getPlayer();
        
        if ($this->plugin->getMatchSystem()->isInMatch($player)) {
            $this->plugin->getMatchSystem()->forfeitMatch($player);
        }
        
        $this->plugin->getCPSCounter()->clearClicks($player);
    }
    
    public function onInteract(PlayerInteractEvent $event): void {
        $player = $event->getPlayer();
        $item = $event->getItem();
        
        $this->plugin->getCPSCounter()->addClick($player);
        
        if ($item->getCustomName() === "§6Duel Menu §7(Right Click)") {
            $event->cancel();
            $this->plugin->getDuelSystem()->openDuelMenu($player);
        } elseif ($item->getCustomName() === "§bKit Manager §7(Right Click)") {
            $event->cancel();
            $this->openKitManager($player);
        }
    }
    
    private function openKitManager(Player $player): void {
        $form = FormAPI::createSimpleForm(function (Player $player, ?int $data) {
            if ($data === null) return;
            
            $player->sendMessage("§aKit manager feature - Customize your hotbar here!");
        });
        
        $form->setTitle("§l§bKit Manager");
        $form->setContent("§7Select a gamemode to customize:");
        $form->addButton("§eSkyWars\n§7Click to customize");
        
        $player->sendForm($form);
    }
    
    public function onChat(PlayerChatEvent $event): void {
        $player = $event->getPlayer();
        $message = strtolower($event->getMessage());
        
        if ($message === "save") {
            if ($this->plugin->getKitSystem()->isEditingKit($player)) {
                $event->cancel();
                $this->plugin->getKitSystem()->saveKit($player);
            }
        }
    }
    
    public function onDamage(EntityDamageEvent $event): void {
        $entity = $event->getEntity();
        
        if (!$entity instanceof Player) {
            return;
        }
        
        if ($event instanceof EntityDamageByEntityEvent) {
            $damager = $event->getDamager();
            
            if ($damager instanceof Player) {
                $isInMatchDamager = $this->plugin->getMatchSystem()->isInMatch($damager);
                $isInMatchVictim = $this->plugin->getMatchSystem()->isInMatch($entity);
                
                if (!$isInMatchDamager || !$isInMatchVictim) {
                    $event->cancel();
                    return;
                }
                
                $this->plugin->getKnockbackSystem()->applyKnockback($event);
                $this->plugin->getCPSCounter()->addClick($damager);
            }
        }
    }
    
    public function onDeath(PlayerDeathEvent $event): void {
        $player = $event->getPlayer();
        
        if (!$this->plugin->getMatchSystem()->isInMatch($player)) {
            return;
        }
        
        $opponent = $this->plugin->getMatchSystem()->getOpponent($player);
        
        if ($opponent !== null) {
            $matchId = array_search($player->getName(), array_column(
                $this->plugin->getMatchSystem()->getActiveMatches(), 'player1'
            )) ?: array_search($player->getName(), array_column(
                $this->plugin->getMatchSystem()->getActiveMatches(), 'player2'
            ));
            
            if ($matchId !== false) {
                $this->plugin->getMatchSystem()->endMatch($opponent, $player, $matchId);
            }
        }
        
        $event->setDrops([]);
    }
    
    public function onBlockBreak(BlockBreakEvent $event): void {
        $player = $event->getPlayer();
        $block = $event->getBlock();
        
        $lobbyWorld = $this->plugin->getServer()->getWorldManager()->getDefaultWorld();
        if ($player->getWorld()->getFolderName() === $lobbyWorld->getFolderName()) {
            if (!$player->hasPermission("skywars.admin")) {
                $event->cancel();
                return;
            }
        }
        
        if (!$this->plugin->getMatchSystem()->isInMatch($player)) {
            if (!$player->hasPermission("skywars.admin")) {
                $event->cancel();
                return;
            }
        }
        
        if ($block->getTypeId() === VanillaBlocks::IRON_ORE()->getTypeId()) {
            $event->setDrops([VanillaBlocks::ANDESITE()->asItem()->setCount(32)]);
        } elseif ($block->getTypeId() === VanillaBlocks::REDSTONE_ORE()->getTypeId() || 
                  $block->getTypeId() === VanillaBlocks::LIT_REDSTONE_ORE()->getTypeId()) {
            
            $event->setDrops([]);
            
            $playerName = $player->getName();
            if (!isset($this->redstoneMined[$playerName])) {
                $this->redstoneMined[$playerName] = 0;
            }
            
            if ($this->redstoneMined[$playerName] < 5) {
                $this->redstoneMined[$playerName]++;
                
                $maxHealth = $player->getMaxHealth();
                $player->setMaxHealth($maxHealth + 2);
                $player->setHealth($player->getHealth() + 2);
                
                $player->getWorld()->addSound($player->getPosition(), new XpLevelUpSound(100));
                $player->sendMessage("§c+1 Heart §7(" . $this->redstoneMined[$playerName] . "/5)");
            } else {
                $player->sendMessage("§cYou have reached the maximum hearts!");
            }
        } elseif ($block->getTypeId() === VanillaBlocks::COAL_ORE()->getTypeId() ||
                  $block->getTypeId() === VanillaBlocks::GOLD_ORE()->getTypeId() ||
                  $block->getTypeId() === VanillaBlocks::DIAMOND_ORE()->getTypeId() ||
                  $block->getTypeId() === VanillaBlocks::EMERALD_ORE()->getTypeId() ||
                  $block->getTypeId() === VanillaBlocks::LAPIS_LAZULI_ORE()->getTypeId()) {
            
            $event->cancel();
            $player->sendMessage("§cThis ore type is disabled in SkyWars!");
        }
    }
    
    public function onBlockPlace(BlockPlaceEvent $event): void {
        $player = $event->getPlayer();
        
        $lobbyWorld = $this->plugin->getServer()->getWorldManager()->getDefaultWorld();
        if ($player->getWorld()->getFolderName() === $lobbyWorld->getFolderName()) {
            if (!$player->hasPermission("skywars.admin")) {
                $event->cancel();
            }
        }
    }
}
