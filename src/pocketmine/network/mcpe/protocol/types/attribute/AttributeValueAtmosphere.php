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
 * Spec name: AtmosphereAttributeData
 * @see AttributeEnvironment
 */
final class AttributeValueAtmosphere extends AttributeValue{
	public const ID = AttributeValueType::ATMOSPHERE;

	public const OPERATION_OVERRIDE = "override";
	public const OPERATION_ALPHA_BLEND = "alpha_blend";

	public function __construct(
		private ?AttributeValueColorValue $skyZenithColor,
		private ?AttributeValueColorValue $skyHorizonColor,
		private ?float $horizonBlendMin,
		private ?float $horizonBlendStart,
		private ?float $horizonBlendMieStart,
		private ?float $horizonBlendMax,
		private ?float $rayleighStrength,
		private ?float $sunMieStrength,
		private ?float $moonMieStrength,
		private ?float $sunGlareShape,
		private string $operation
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	public function getSkyZenithColor() : ?AttributeValueColorValue{ return $this->skyZenithColor; }

	public function getSkyHorizonColor() : ?AttributeValueColorValue{ return $this->skyHorizonColor; }

	public function getHorizonBlendMin() : ?float{ return $this->horizonBlendMin; }

	public function getHorizonBlendStart() : ?float{ return $this->horizonBlendStart; }

	public function getHorizonBlendMieStart() : ?float{ return $this->horizonBlendMieStart; }

	public function getHorizonBlendMax() : ?float{ return $this->horizonBlendMax; }

	public function getRayleighStrength() : ?float{ return $this->rayleighStrength; }

	public function getSunMieStrength() : ?float{ return $this->sunMieStrength; }

	public function getMoonMieStrength() : ?float{ return $this->moonMieStrength; }

	public function getSunGlareShape() : ?float{ return $this->sunGlareShape; }

	public function getOperation() : string{ return $this->operation; }

	public static function read(NetworkBinaryStream $in) : self{
		$skyZenithColor = $in->readOptional(fn() => AttributeValueColorRGBArray::readRGB($in));
		$skyHorizonColor = $in->readOptional(fn() => AttributeValueColorRGBArray::readRGB($in));
		$horizonBlendMin = $in->readOptional(fn() => $in->getLFloat());
		$horizonBlendStart = $in->readOptional(fn() => $in->getLFloat());
		$horizonBlendMieStart = $in->readOptional(fn() => $in->getLFloat());
		$horizonBlendMax = $in->readOptional(fn() => $in->getLFloat());
		$rayleighStrength = $in->readOptional(fn() => $in->getLFloat());
		$sunMieStrength = $in->readOptional(fn() => $in->getLFloat());
		$moonMieStrength = $in->readOptional(fn() => $in->getLFloat());
		$sunGlareShape = $in->readOptional(fn() => $in->getLFloat());
		$operation = $in->getString();

		return new self(
			$skyZenithColor,
			$skyHorizonColor,
			$horizonBlendMin,
			$horizonBlendStart,
			$horizonBlendMieStart,
			$horizonBlendMax,
			$rayleighStrength,
			$sunMieStrength,
			$moonMieStrength,
			$sunGlareShape,
			$operation
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->writeOptional($this->skyZenithColor, fn(AttributeValueColorValue $v) => AttributeValueColorRGBArray::writeRGB($out, $v));
		$out->writeOptional($this->skyHorizonColor, fn(AttributeValueColorValue $v) => AttributeValueColorRGBArray::writeRGB($out, $v));
		$out->writeOptional($this->horizonBlendMin, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->horizonBlendStart, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->horizonBlendMieStart, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->horizonBlendMax, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->rayleighStrength, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->sunMieStrength, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->moonMieStrength, fn(float $v) => $out->putLFloat($v));
		$out->writeOptional($this->sunGlareShape, fn(float $v) => $out->putLFloat($v));
		$out->putString($this->operation);
	}
}
