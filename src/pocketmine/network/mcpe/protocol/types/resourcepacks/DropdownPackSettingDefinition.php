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
use pocketmine\network\mcpe\protocol\ListSizeLimits;
use UnexpectedValueException as PacketDecodeException;
use function count;

/**
 * Spec name: DropdownSetting
 */
final class DropdownPackSettingDefinition extends PackSettingDefinition{

	/**
	 * @param PackSettingDropdownOption[] $options
	 * @phpstan-param list<PackSettingDropdownOption> $options
	 */
	public function __construct(
		private string $name,
		private string $text,
		private array $options,
		private string $default
	){}

	public function getTypeId() : int{
		return PackSettingDefinitionType::DROPDOWN;
	}

	public function getName() : string{ return $this->name; }

	public function getText() : string{ return $this->text; }

	/**
	 * @return PackSettingDropdownOption[]
	 * @phpstan-return list<PackSettingDropdownOption>
	 */
	public function getOptions() : array{ return $this->options; }

	public function getDefault() : string{ return $this->default; }

	public static function readFields(NetworkBinaryStream $in) : self{
		$name = $in->getString();
		$text = $in->getString();
		$options = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			if($i >= ListSizeLimits::DROPDOWN_SETTING_OPTIONS){
				throw new PacketDecodeException("Too many dropdown setting options");
			}
			$options[] = PackSettingDropdownOption::read($in);
		}
		$default = $in->getString();

		return new self($name, $text, $options, $default);
	}

	protected function writeFields(NetworkBinaryStream $out) : void{
		$out->putString($this->name);
		$out->putString($this->text);
		$out->putUnsignedVarInt(count($this->options));
		foreach($this->options as $option){
			$option->write($out);
		}
		$out->putString($this->default);
	}
}
