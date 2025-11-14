<?php

namespace SkyWarsPractice\Systems;

use pocketmine\entity\Attribute;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\player\Player;
use SkyWarsPractice\Main;

class KnockbackSystem {
    
    private Main $plugin;
    private float $horizontalKB;
    private float $verticalKB;
    private int $hitCooldown;
    
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
        $config = $plugin->getKBConfig();
        $this->horizontalKB = (float)$config->get("horizontal", 0.4);
        $this->verticalKB = (float)$config->get("vertical", 0.4);
        $this->hitCooldown = (int)$config->get("hit_cooldown", 10);
    }
    
    public function setKnockback(float $horizontal, float $vertical, int $hitCooldown): void {
        $this->horizontalKB = $horizontal;
        $this->verticalKB = $vertical;
        $this->hitCooldown = $hitCooldown;
        
        $config = $this->plugin->getKBConfig();
        $config->set("horizontal", $horizontal);
        $config->set("vertical", $vertical);
        $config->set("hit_cooldown", $hitCooldown);
        $config->save();
    }
    
    public function applyKnockback(EntityDamageByEntityEvent $event): void {
        $damager = $event->getDamager();
        $victim = $event->getEntity();
        
        if (!$damager instanceof Player || !$victim instanceof Player) {
            return;
        }
        
        $event->setKnockBack($this->horizontalKB);
        $event->setAttackCooldown($this->hitCooldown);
        
        $motion = $victim->getMotion();
        $victim->setMotion($motion->withComponents(
            $motion->getX(),
            $this->verticalKB,
            $motion->getZ()
        ));
    }
    
    public function getHorizontalKB(): float {
        return $this->horizontalKB;
    }
    
    public function getVerticalKB(): float {
        return $this->verticalKB;
    }
    
    public function getHitCooldown(): int {
        return $this->hitCooldown;
    }
}
