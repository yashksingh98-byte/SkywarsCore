<?php

namespace SkyWarsPractice\Systems;

use pocketmine\player\Player;
use SkyWarsPractice\Main;
use SkyWarsPractice\Utils\FormAPI;

class DuelSystem {
    
    private Main $plugin;
    private array $duelRequests = [];
    
    public function __construct(Main $plugin) {
        $this->plugin = $plugin;
    }
    
    public function openDuelMenu(Player $player): void {
        $form = FormAPI::createSimpleForm(function (Player $player, ?int $data) {
            if ($data === null) return;
            
            if ($data === 0) {
                $this->openSendDuelForm($player);
            } elseif ($data === 1) {
                $this->openDuelRequestsForm($player);
            }
        });
        
        $form->setTitle("§l§6Duel Menu");
        $form->setContent("§7Choose an option:");
        $form->addButton("§aSend Duel Request\n§7Challenge a player");
        $form->addButton("§bDuel Requests\n§7View incoming requests");
        
        $player->sendForm($form);
    }
    
    private function openSendDuelForm(Player $player): void {
        $onlinePlayers = [];
        foreach ($this->plugin->getServer()->getOnlinePlayers() as $p) {
            if ($p->getName() !== $player->getName() && !$this->plugin->getMatchSystem()->isInMatch($p)) {
                $onlinePlayers[] = $p->getName();
            }
        }
        
        $form = FormAPI::createSimpleForm(function (Player $player, ?int $data) use ($onlinePlayers) {
            if ($data === null) return;
            
            if (!isset($onlinePlayers[$data])) return;
            
            $targetName = $onlinePlayers[$data];
            $target = $this->plugin->getServer()->getPlayerExact($targetName);
            
            if ($target === null) {
                $player->sendMessage("§cThat player is no longer online!");
                return;
            }
            
            $this->sendDuelRequest($player, $target);
        });
        
        $form->setTitle("§l§aSend Duel");
        $form->setContent("§7Select a player to challenge:");
        
        if (empty($onlinePlayers)) {
            $player->sendMessage("§cNo players available to duel!");
            return;
        }
        
        foreach ($onlinePlayers as $playerName) {
            $form->addButton("§e" . $playerName . "\n§7Click to challenge");
        }
        
        $player->sendForm($form);
    }
    
    private function openDuelRequestsForm(Player $player): void {
        $requests = $this->getDuelRequests($player);
        
        if (empty($requests)) {
            $player->sendMessage("§cYou have no pending duel requests!");
            return;
        }
        
        $form = FormAPI::createSimpleForm(function (Player $player, ?int $data) use ($requests) {
            if ($data === null) return;
            
            $requesters = array_values($requests);
            if (!isset($requesters[$data])) return;
            
            $requester = $this->plugin->getServer()->getPlayerExact($requesters[$data]);
            if ($requester === null) {
                $player->sendMessage("§cThat player is no longer online!");
                return;
            }
            
            $this->acceptDuelRequest($player, $requester);
        });
        
        $form->setTitle("§l§bDuel Requests");
        $form->setContent("§7Click to accept a duel request:");
        
        foreach ($requests as $requesterName) {
            $form->addButton("§e{$requesterName}\n§aClick to accept");
        }
        
        $player->sendForm($form);
    }
    
    public function sendDuelRequest(Player $sender, Player $target): void {
        $this->duelRequests[$target->getName()][] = $sender->getName();
        
        $sender->sendMessage("§aDuel request sent to §e" . $target->getName());
        $target->sendMessage("§e" . $sender->getName() . " §ahas sent you a duel request! Use your sword to view requests.");
    }
    
    public function getDuelRequests(Player $player): array {
        return $this->duelRequests[$player->getName()] ?? [];
    }
    
    public function acceptDuelRequest(Player $player, Player $requester): void {
        if (isset($this->duelRequests[$player->getName()])) {
            $key = array_search($requester->getName(), $this->duelRequests[$player->getName()]);
            if ($key !== false) {
                unset($this->duelRequests[$player->getName()][$key]);
            }
        }
        
        $player->sendMessage("§aAccepted duel request from §e" . $requester->getName());
        $requester->sendMessage("§e" . $player->getName() . " §aaccepted your duel request!");
        
        $this->plugin->getMatchSystem()->startMatch($player, $requester);
    }
}
