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
use UnexpectedValueException as PacketDecodeException;

/**
 * @see RemotePackSettingsPack
 */
abstract class PackSettingDefinition{

	abstract public function getTypeId() : int;

	abstract protected function writeFields(NetworkBinaryStream $out) : void;

	public static function read(NetworkBinaryStream $in) : self{
		$typeId = $in->getUnsignedVarInt();
		$typeName = $in->getString();
		$expectedTypeName = PackSettingDefinitionType::name($typeId);
		if($typeName !== $expectedTypeName){
			throw new PacketDecodeException("Pack setting type \"$typeName\" does not match variant $typeId (\"$expectedTypeName\")");
		}
		return match($typeId){
			PackSettingDefinitionType::LABEL => LabelPackSettingDefinition::readFields($in),
			PackSettingDefinitionType::SLIDER => SliderPackSettingDefinition::readFields($in),
			PackSettingDefinitionType::TOGGLE => TogglePackSettingDefinition::readFields($in),
			PackSettingDefinitionType::DROPDOWN => DropdownPackSettingDefinition::readFields($in),
			PackSettingDefinitionType::MULTI_SELECT => MultiSelectPackSettingDefinition::readFields($in),
			default => throw new PacketDecodeException("Unknown pack setting type $typeId"),
		};
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putUnsignedVarInt($this->getTypeId());
		$out->putString(PackSettingDefinitionType::name($this->getTypeId()));
		$this->writeFields($out);
	}
}
