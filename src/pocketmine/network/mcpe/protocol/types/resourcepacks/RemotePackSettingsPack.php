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
use pocketmine\network\mcpe\protocol\types\BoolPackSetting;
use pocketmine\network\mcpe\protocol\types\FloatPackSetting;
use pocketmine\network\mcpe\protocol\types\PackSetting;
use pocketmine\network\mcpe\protocol\types\PackSettingType;
use pocketmine\network\mcpe\protocol\types\StringArrayPackSetting;
use pocketmine\network\mcpe\protocol\types\StringPackSetting;
use pocketmine\utils\UUID;
use UnexpectedValueException as PacketDecodeException;
use function count;

/**
 * Spec name: RemotePackSettingsPack
 */
final class RemotePackSettingsPack{

	/**
	 * @param PackSettingDefinition[]          $settingsDefinitions
	 * @param PackSetting[]                    $settingsValues
	 * @param RemotePackSettingsLocalization[] $localizationKeys
	 * @phpstan-param list<PackSettingDefinition>          $settingsDefinitions
	 * @phpstan-param array<string, PackSetting>           $settingsValues
	 * @phpstan-param list<RemotePackSettingsLocalization> $localizationKeys
	 */
	public function __construct(
		private UUID $packId,
		private string $packVersion,
		private string $contentId,
		private string $name,
		private string $description,
		private bool $isMarketplaceItem,
		private bool $isPlatformLocked,
		private bool $isAddon,
		private array $settingsDefinitions,
		private array $settingsValues,
		private array $localizationKeys
	){}

	public function getPackId() : UUID{ return $this->packId; }

	public function getPackVersion() : string{ return $this->packVersion; }

	public function getContentId() : string{ return $this->contentId; }

	public function getName() : string{ return $this->name; }

	public function getDescription() : string{ return $this->description; }

	public function isMarketplaceItem() : bool{ return $this->isMarketplaceItem; }

	public function isPlatformLocked() : bool{ return $this->isPlatformLocked; }

	public function isAddon() : bool{ return $this->isAddon; }

	/**
	 * @return PackSettingDefinition[]
	 * @phpstan-return list<PackSettingDefinition>
	 */
	public function getSettingsDefinitions() : array{ return $this->settingsDefinitions; }

	/**
	 * @return PackSetting[]
	 * @phpstan-return array<string, PackSetting>
	 */
	public function getSettingsValues() : array{ return $this->settingsValues; }

	/**
	 * @return RemotePackSettingsLocalization[]
	 * @phpstan-return list<RemotePackSettingsLocalization>
	 */
	public function getLocalizationKeys() : array{ return $this->localizationKeys; }

	public static function read(NetworkBinaryStream $in) : self{
		$packId = $in->getUUID();
		$packVersion = $in->getString();
		$contentId = $in->getString();
		$name = $in->getString();
		$description = $in->getString();
		$isMarketplaceItem = $in->getBool();
		$isPlatformLocked = $in->getBool();
		$isAddon = $in->getBool();

		$settingsDefinitions = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$settingsDefinitions[] = PackSettingDefinition::read($in);
		}

		$settingsValues = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$setting = self::readSettingValue($in);
			$settingName = $setting->getName();
			if(isset($settingsValues[$settingName])){
				throw new PacketDecodeException("Repeated pack setting value for \"$settingName\"");
			}
			$settingsValues[$settingName] = $setting;
		}

		$localizationKeys = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			$localizationKeys[] = RemotePackSettingsLocalization::read($in);
		}

		return new self(
			$packId,
			$packVersion,
			$contentId,
			$name,
			$description,
			$isMarketplaceItem,
			$isPlatformLocked,
			$isAddon,
			$settingsDefinitions,
			$settingsValues,
			$localizationKeys
		);
	}

	private static function readSettingValue(NetworkBinaryStream $in) : PackSetting{
		$settingName = $in->getString();
		$type = $in->getUnsignedVarInt();
		return match($type){
			PackSettingType::FLOAT => FloatPackSetting::read($in, $settingName),
			PackSettingType::BOOL => BoolPackSetting::read($in, $settingName),
			PackSettingType::STRING => StringPackSetting::read($in, $settingName),
			PackSettingType::STRING_ARRAY => StringArrayPackSetting::read($in, $settingName),
			default => throw new PacketDecodeException("Unknown pack setting value type $type"),
		};
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putUUID($this->packId);
		$out->putString($this->packVersion);
		$out->putString($this->contentId);
		$out->putString($this->name);
		$out->putString($this->description);
		$out->putBool($this->isMarketplaceItem);
		$out->putBool($this->isPlatformLocked);
		$out->putBool($this->isAddon);

		$out->putUnsignedVarInt(count($this->settingsDefinitions));
		foreach($this->settingsDefinitions as $definition){
			$definition->write($out);
		}

		$out->putUnsignedVarInt(count($this->settingsValues));
		foreach($this->settingsValues as $settingName => $setting){
			$out->putString((string) $settingName);
			$out->putUnsignedVarInt($setting->getTypeId());
			$setting->write($out);
		}

		$out->putUnsignedVarInt(count($this->localizationKeys));
		foreach($this->localizationKeys as $localization){
			$localization->write($out);
		}
	}
}
