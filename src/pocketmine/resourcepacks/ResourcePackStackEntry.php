<?php

declare(strict_types=1);

namespace pocketmine\resourcepacks;

class ResourcePackStackEntry{

	public function __construct(
		private string $packId,
		private string $packVersion
	){
	}

	public static function fromPack(ResourcePack $pack) : self{
		return new self($pack->getPackId(), $pack->getPackVersion());
	}

	public function getPackId() : string{
		return $this->packId;
	}

	public function getPackVersion() : string{
		return $this->packVersion;
	}
}
