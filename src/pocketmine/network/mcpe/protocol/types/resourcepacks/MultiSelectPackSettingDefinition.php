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
 * Spec name: MultiSelectSetting
 */
final class MultiSelectPackSettingDefinition extends PackSettingDefinition{

	/**
	 * @param PackSettingDropdownOption[] $options
	 * @param string[]                    $defaults
	 * @phpstan-param list<PackSettingDropdownOption> $options
	 * @phpstan-param list<string>                    $defaults
	 */
	public function __construct(
		private string $name,
		private string $text,
		private array $options,
		private array $defaults,
		private string $selectionText
	){}

	public function getTypeId() : int{
		return PackSettingDefinitionType::MULTI_SELECT;
	}

	public function getName() : string{ return $this->name; }

	public function getText() : string{ return $this->text; }

	/**
	 * @return PackSettingDropdownOption[]
	 * @phpstan-return list<PackSettingDropdownOption>
	 */
	public function getOptions() : array{ return $this->options; }

	/**
	 * @return string[]
	 * @phpstan-return list<string>
	 */
	public function getDefaults() : array{ return $this->defaults; }

	public function getSelectionText() : string{ return $this->selectionText; }

	public static function readFields(NetworkBinaryStream $in) : self{
		$name = $in->getString();
		$text = $in->getString();
		$options = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			if($i >= ListSizeLimits::MULTI_SELECT_SETTING_OPTIONS){
				throw new PacketDecodeException("Too many multi-select setting options");
			}
			$options[] = PackSettingDropdownOption::read($in);
		}
		$defaults = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			if($i >= ListSizeLimits::MULTI_SELECT_SETTING_DEFAULTS){
				throw new PacketDecodeException("Too many multi-select setting defaults");
			}
			$defaults[] = $in->getString();
		}
		$selectionText = $in->getString();

		return new self($name, $text, $options, $defaults, $selectionText);
	}

	protected function writeFields(NetworkBinaryStream $out) : void{
		$out->putString($this->name);
		$out->putString($this->text);
		$out->putUnsignedVarInt(count($this->options));
		foreach($this->options as $option){
			$option->write($out);
		}
		$out->putUnsignedVarInt(count($this->defaults));
		foreach($this->defaults as $default){
			$out->putString($default);
		}
		$out->putString($this->selectionText);
	}
}
