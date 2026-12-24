<?php

/*
 * This file is part of BedrockProtocol.
 * Copyright (C) 2014-2022 PocketMine Team <https://github.com/pmmp/BedrockProtocol>
 *
 * BedrockProtocol is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol\types\resourcepacks;

use pocketmine\network\mcpe\NetworkBinaryStream;

/**
 * Spec name: ToggleSetting
 */
final class TogglePackSettingDefinition extends PackSettingDefinition{

	public function __construct(
		private string $name,
		private string $text,
		private bool $default
	){}

	public function getTypeId() : int{
		return PackSettingDefinitionType::TOGGLE;
	}

	public function getName() : string{ return $this->name; }

	public function getText() : string{ return $this->text; }

	public function getDefault() : bool{ return $this->default; }

	public static function readFields(NetworkBinaryStream $in) : self{
		$name = $in->getString();
		$text = $in->getString();
		$default = $in->getBool();

		return new self($name, $text, $default);
	}

	protected function writeFields(NetworkBinaryStream $out) : void{
		$out->putString($this->name);
		$out->putString($this->text);
		$out->putBool($this->default);
	}
}
