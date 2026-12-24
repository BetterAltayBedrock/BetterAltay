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

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\NetworkBinaryStream;

final class StringArrayPackSetting extends PackSetting{
	public const ID = PackSettingType::STRING_ARRAY;

	/** @var string[] */
	private array $value;

	/**
	 * @param string[] $value
	 * @phpstan-param list<string> $value
	 */
	public function __construct(string $name, array $value){
		parent::__construct($name);
		$this->value = $value;
	}

	/**
	 * @return string[]
	 * @phpstan-return list<string>
	 */
	public function getValue() : array{
		return $this->value;
	}

	public function getTypeId() : int{
		return self::ID;
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putUnsignedVarInt(count($this->value));
		foreach($this->value as $value){
			$out->putString($value);
		}
	}

	public static function read(NetworkBinaryStream $in, string $name) : self{
		$value = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$value[] = $in->getString();
		}
		return new self($name, $value);
	}
}
