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

namespace pocketmine\network\mcpe\protocol\types\attribute;

use pocketmine\network\mcpe\NetworkBinaryStream;

/**
 * Spec name: LightingAttributeData
 * @see AttributeEnvironment
 */
final class AttributeValueLighting extends AttributeValue{
	public const ID = AttributeValueType::LIGHTING;

	public const OPERATION_OVERRIDE = "override";
	public const OPERATION_ALPHA_BLEND = "alpha_blend";

	public function __construct(
		private ?float $sunIlluminance,
		private ?AttributeValueColorValue $sunColor,
		private ?float $moonIlluminance,
		private ?AttributeValueColorValue $moonColor,
		private ?float $orbitalOffsetDegrees,
		private ?float $flashIlluminance,
		private ?AttributeValueColorValue $flashColor,
		private ?float $emissiveDesaturation,
		private ?float $ambientIlluminance,
		private ?AttributeValueColorValue $ambientColor,
		private ?float $skyIntensity,
		private string $operation
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	public function getSunIlluminance() : ?float{ return $this->sunIlluminance; }

	public function getSunColor() : ?AttributeValueColorValue{ return $this->sunColor; }

	public function getMoonIlluminance() : ?float{ return $this->moonIlluminance; }

	public function getMoonColor() : ?AttributeValueColorValue{ return $this->moonColor; }

	public function getOrbitalOffsetDegrees() : ?float{ return $this->orbitalOffsetDegrees; }

	public function getFlashIlluminance() : ?float{ return $this->flashIlluminance; }

	public function getFlashColor() : ?AttributeValueColorValue{ return $this->flashColor; }

	public function getEmissiveDesaturation() : ?float{ return $this->emissiveDesaturation; }

	public function getAmbientIlluminance() : ?float{ return $this->ambientIlluminance; }

	public function getAmbientColor() : ?AttributeValueColorValue{ return $this->ambientColor; }

	public function getSkyIntensity() : ?float{ return $this->skyIntensity; }

	public function getOperation() : string{ return $this->operation; }

	public static function read(NetworkBinaryStream $in) : self{
		$sunIlluminance = $in->readOptional(fn() => $in->getLFloat());
		$sunColor = $in->readOptional(fn() => AttributeValueColorRGBArray::readRGB($in));
		$moonIlluminance = $in->readOptional(fn() => $in->getLFloat());
		$moonColor = $in->readOptional(fn() => AttributeValueColorRGBArray::readRGB($in));
		$orbitalOffsetDegrees = $in->readOptional(fn() => $in->getLFloat());
		$flashIlluminance = $in->readOptional(fn() => $in->getLFloat());
		$flashColor = $in->readOptional(fn() => AttributeValueColorRGBArray::readRGB($in));
		$emissiveDesaturation = $in->readOptional(fn() => $in->getLFloat());
		$ambientIlluminance = $in->readOptional(fn() => $in->getLFloat());
		$ambientColor = $in->readOptional(fn() => AttributeValueColorRGBArray::readRGB($in));
		$skyIntensity = $in->readOptional(fn() => $in->getLFloat());
		$operation = $in->getString();

		return new self(
			$sunIlluminance,
			$sunColor,
			$moonIlluminance,
			$moonColor,
			$orbitalOffsetDegrees,
			$flashIlluminance,
			$flashColor,
			$emissiveDesaturation,
			$ambientIlluminance,
			$ambientColor,
			$skyIntensity,
			$operation
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->writeOptional($this->sunIlluminance, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->sunColor, fn(AttributeValueColorValue $v) => AttributeValueColorRGBArray::writeRGB($out, $v));
		$out->writeOptional($this->moonIlluminance, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->moonColor, fn(AttributeValueColorValue $v) => AttributeValueColorRGBArray::writeRGB($out, $v));
		$out->writeOptional($this->orbitalOffsetDegrees, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->flashIlluminance, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->flashColor, fn(AttributeValueColorValue $v) => AttributeValueColorRGBArray::writeRGB($out, $v));
		$out->writeOptional($this->emissiveDesaturation, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->ambientIlluminance, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->ambientColor, fn(AttributeValueColorValue $v) => AttributeValueColorRGBArray::writeRGB($out, $v));
		$out->writeOptional($this->skyIntensity, fn(float $v) => $out->putLFloat($v));
		$out->putString($this->operation);
	}
}
