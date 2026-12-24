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
use function count;

/**
 * Spec name: RemotePackSettingsLocalization
 */
final class RemotePackSettingsLocalization{

	/**
	 * @param string[] $localizedValues
	 * @phpstan-param array<string, string> $localizedValues
	 */
	public function __construct(
		private string $locKey,
		private array $localizedValues
	){}

	public function getLocKey() : string{ return $this->locKey; }

	/**
	 * @return string[]
	 * @phpstan-return array<string, string>
	 */
	public function getLocalizedValues() : array{ return $this->localizedValues; }

	public static function read(NetworkBinaryStream $in) : self{
		$locKey = $in->getString();
		$localizedValues = [];
		$entries = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$entries[] = [$in->getString(), $in->getString()];
		}
		foreach($entries as [$language, $value]){
			if(isset($localizedValues[$language])){
				throw new PacketDecodeException("Repeated localized value for \"$language\"");
			}
			$localizedValues[$language] = $value;
		}

		return new self($locKey, $localizedValues);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putString($this->locKey);
		$out->putUnsignedVarInt(count($this->localizedValues));
		foreach($this->localizedValues as $language => $value){
			$out->putString((string) $language);
			$out->putString($value);
		}
	}
}
