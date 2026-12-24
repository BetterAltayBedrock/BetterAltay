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
 * Spec name: LabelSetting
 */
final class LabelPackSettingDefinition extends PackSettingDefinition{

	public function __construct(
		private string $text
	){}

	public function getTypeId() : int{
		return PackSettingDefinitionType::LABEL;
	}

	public function getText() : string{ return $this->text; }

	public static function readFields(NetworkBinaryStream $in) : self{
		$text = $in->getString();

		return new self($text);
	}

	protected function writeFields(NetworkBinaryStream $out) : void{
		$out->putString($this->text);
	}
}
