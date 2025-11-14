<?php

namespace SkyWarsPractice\Utils;

use pocketmine\form\Form;
use pocketmine\player\Player;
use Closure;

class FormAPI {
    
    public static function createSimpleForm(Closure $onSubmit): SimpleForm {
        return new SimpleForm($onSubmit);
    }
    
    public static function createCustomForm(Closure $onSubmit): CustomForm {
        return new CustomForm($onSubmit);
    }
    
    public static function createModalForm(Closure $onSubmit): ModalForm {
        return new ModalForm($onSubmit);
    }
}

class SimpleForm implements Form {
    
    private array $data = [];
    private Closure $onSubmit;
    
    public function __construct(Closure $onSubmit) {
        $this->onSubmit = $onSubmit;
        $this->data["type"] = "form";
        $this->data["title"] = "";
        $this->data["content"] = "";
        $this->data["buttons"] = [];
    }
    
    public function setTitle(string $title): void {
        $this->data["title"] = $title;
    }
    
    public function setContent(string $content): void {
        $this->data["content"] = $content;
    }
    
    public function addButton(string $text, int $imageType = -1, string $imagePath = ""): void {
        $button = ["text" => $text];
        if ($imageType !== -1) {
            $button["image"] = [
                "type" => $imageType === 0 ? "path" : "url",
                "data" => $imagePath
            ];
        }
        $this->data["buttons"][] = $button;
    }
    
    public function handleResponse(Player $player, $data): void {
        ($this->onSubmit)($player, $data);
    }
    
    public function jsonSerialize(): array {
        return $this->data;
    }
}

class CustomForm implements Form {
    
    private array $data = [];
    private Closure $onSubmit;
    
    public function __construct(Closure $onSubmit) {
        $this->onSubmit = $onSubmit;
        $this->data["type"] = "custom_form";
        $this->data["title"] = "";
        $this->data["content"] = [];
    }
    
    public function setTitle(string $title): void {
        $this->data["title"] = $title;
    }
    
    public function addLabel(string $text): void {
        $this->data["content"][] = [
            "type" => "label",
            "text" => $text
        ];
    }
    
    public function addInput(string $text, string $placeholder = "", string $default = ""): void {
        $this->data["content"][] = [
            "type" => "input",
            "text" => $text,
            "placeholder" => $placeholder,
            "default" => $default
        ];
    }
    
    public function addToggle(string $text, bool $default = false): void {
        $this->data["content"][] = [
            "type" => "toggle",
            "text" => $text,
            "default" => $default
        ];
    }
    
    public function addSlider(string $text, float $min, float $max, float $step = 1.0, float $default = 0.0): void {
        $this->data["content"][] = [
            "type" => "slider",
            "text" => $text,
            "min" => $min,
            "max" => $max,
            "step" => $step,
            "default" => $default
        ];
    }
    
    public function addDropdown(string $text, array $options, int $default = 0): void {
        $this->data["content"][] = [
            "type" => "dropdown",
            "text" => $text,
            "options" => $options,
            "default" => $default
        ];
    }
    
    public function handleResponse(Player $player, $data): void {
        ($this->onSubmit)($player, $data);
    }
    
    public function jsonSerialize(): array {
        return $this->data;
    }
}

class ModalForm implements Form {
    
    private array $data = [];
    private Closure $onSubmit;
    
    public function __construct(Closure $onSubmit) {
        $this->onSubmit = $onSubmit;
        $this->data["type"] = "modal";
        $this->data["title"] = "";
        $this->data["content"] = "";
        $this->data["button1"] = "";
        $this->data["button2"] = "";
    }
    
    public function setTitle(string $title): void {
        $this->data["title"] = $title;
    }
    
    public function setContent(string $content): void {
        $this->data["content"] = $content;
    }
    
    public function setButton1(string $text): void {
        $this->data["button1"] = $text;
    }
    
    public function setButton2(string $text): void {
        $this->data["button2"] = $text;
    }
    
    public function handleResponse(Player $player, $data): void {
        ($this->onSubmit)($player, $data);
    }
    
    public function jsonSerialize(): array {
        return $this->data;
    }
}
