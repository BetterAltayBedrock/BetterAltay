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

/**
 * @see AttributeValue
 */
final class AttributeValueType{
	public const BOOL = 0;
	public const FLOAT = 1;
	public const COLOR = 2;
	public const STRING = 3;
	public const LIGHTING = 4;
	public const ATMOSPHERE = 5;
}
