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
 * Spec name: DropdownOption
 * @see DropdownPackSettingDefinition
 * @see MultiSelectPackSettingDefinition
 */
final class PackSettingDropdownOption{

	public function __construct(
		private string $name,
		private string $text
	){}

	public function getName() : string{ return $this->name; }

	public function getText() : string{ return $this->text; }

	public static function read(NetworkBinaryStream $in) : self{
		$name = $in->getString();
		$text = $in->getString();

		return new self($name, $text);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putString($this->name);
		$out->putString($this->text);
	}
}
