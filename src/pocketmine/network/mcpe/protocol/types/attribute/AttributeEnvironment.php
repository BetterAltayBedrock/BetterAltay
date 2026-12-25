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
 * @see AttributeLayer&AttributesUpdateEnvironment
 */
final class AttributeEnvironment{

	public function __construct(
		private string $name,
		private AttributeEnvironmentPayload $payload
	){}

	public function getName() : string{ return $this->name; }

	public function getPayload() : AttributeEnvironmentPayload{ return $this->payload; }

	public static function read(NetworkBinaryStream $in) : self{
		$name = $in->getString();
		$payload = AttributeEnvironmentPayload::read($in);

		return new self(
			$name,
			$payload
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putString($this->name);
		$out->putUnsignedVarInt($this->payload->getTypeId());
		$this->payload->write($out);
	}
}
