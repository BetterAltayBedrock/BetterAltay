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

use UnexpectedValueException as PacketDecodeException;

/**
 * Spec name: SettingType
 * @see PackSettingDefinition
 */
final class PackSettingDefinitionType{

	private function __construct(){
		//NOOP
	}

	public const LABEL = 0;
	public const SLIDER = 1;
	public const TOGGLE = 2;
	public const DROPDOWN = 3;
	public const MULTI_SELECT = 4;

	private const NAMES = [
		self::LABEL => "label",
		self::SLIDER => "slider",
		self::TOGGLE => "toggle",
		self::DROPDOWN => "dropdown",
		self::MULTI_SELECT => "multiselect",
	];

	/**
	 * @throws PacketDecodeException
	 */
	public static function name(int $typeId) : string{
		return self::NAMES[$typeId] ?? throw new PacketDecodeException("Unknown pack setting type $typeId");
	}
}
