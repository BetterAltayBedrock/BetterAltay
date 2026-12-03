<?php

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

#include <rules/DataPacket.h>

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\SerializableVoxelCells;
use pocketmine\network\mcpe\protocol\types\SerializableVoxelShape;
use pocketmine\utils\AssumptionFailedError;
use function array_fill;
use function array_unique;
use function array_values;
use function count;
use function file_get_contents;
use function intdiv;
use function is_array;
use function is_string;
use function json_decode;
use function sort;
use const pocketmine\RESOURCE_PATH;
use const SORT_NUMERIC;
use const SORT_REGULAR;

class VoxelShapesPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::VOXEL_SHAPES_PACKET;

	/** @var VoxelShapesPacket|null */
	private static ?VoxelShapesPacket $cachedPacket = null;

	/**
	 * @var SerializableVoxelShape[]
	 * @phpstan-var list<SerializableVoxelShape>
	 */
	 public array $shapes = [];
	/**
	 * @var int[]
	 * @phpstan-var array<string, int>
	 */
	 public array $names = [];
	 public int $customShapeCount = 0;

	/**
	 * Builds the packet from the vanilla voxel shape data shipped with the server
	 * (src/pocketmine/resources/vanilla/voxel_shapes.json).
	 */
	public static function fromJson() : self{
		if(self::$cachedPacket !== null){
			return self::$cachedPacket;
		}

		$content = file_get_contents(RESOURCE_PATH . '/vanilla/voxel_shapes.json');
		$jsonData = $content !== false ? json_decode($content, true) : null;

		if(!is_array($jsonData)){
			throw new AssumptionFailedError("Invalid or missing voxel_shapes.json");
		}

		$result = new self;
		foreach($jsonData as $entry){
			if(!is_array($entry)){
				throw new AssumptionFailedError("Invalid voxel shape entry found in voxel_shapes.json");
			}

			//the client finds a shape by the name the server gives it, so the names have to travel with the
			//shapes. A shape without a name is still sent, because the named ones are found by their position
			//in the list.
			$identifier = $entry['identifier'] ?? null;
			if(is_string($identifier)){
				$result->names[$identifier] = count($result->shapes);
			}

			$boxes = $entry['boxes'] ?? [];
			if(!is_array($boxes)){
				throw new AssumptionFailedError("Invalid voxel shape box list found in voxel_shapes.json");
			}
			$result->shapes[] = self::shapeFromBoxes($boxes);
		}

		return self::$cachedPacket = $result;
	}

	/**
	 * Converts a list of axis-aligned boxes (in 1/16 block units) into the cell grid used by the protocol,
	 * whose cutting planes are relative to the block (0-1).
	 *
	 * @param list<array{0: list<float|int>, 1: list<float|int>}> $boxes
	 */
	private static function shapeFromBoxes(array $boxes) : SerializableVoxelShape{
		if($boxes === []){
			//an empty shape still carries one cutting plane per axis, the same as the game sends
			return new SerializableVoxelShape(new SerializableVoxelCells(0, 0, 0, []), [0.0], [0.0], [0.0]);
		}

		$normalized = [];
		$coordinates = [[], [], []];
		foreach($boxes as $box){
			if(count($box) !== 2 || count($box[0]) !== 3 || count($box[1]) !== 3){
				throw new AssumptionFailedError("Invalid box found in voxel_shapes.json");
			}
			[$min, $max] = $box;

			$box = [
				[$min[0] / 16.0, $min[1] / 16.0, $min[2] / 16.0],
				[$max[0] / 16.0, $max[1] / 16.0, $max[2] / 16.0]
			];
			$normalized[] = $box;
			for($axis = 0; $axis < 3; ++$axis){
				$coordinates[$axis][] = $box[0][$axis];
				$coordinates[$axis][] = $box[1][$axis];
			}
		}

		$xCoordinates = self::sortedAxis($coordinates[0]);
		$yCoordinates = self::sortedAxis($coordinates[1]);
		$zCoordinates = self::sortedAxis($coordinates[2]);

		$resX = count($xCoordinates) - 1;
		$resY = count($yCoordinates) - 1;
		$resZ = count($zCoordinates) - 1;

		if($resX > 255 || $resY > 255 || $resZ > 255){
			throw new AssumptionFailedError("Voxel shape exceeds the maximum of 255 cells per axis");
		}

		//one bit per cell, x-major with z varying fastest
		$storage = array_fill(0, intdiv($resX * $resY * $resZ + 7, 8), 0);

		for($z = 0; $z < $resZ; ++$z){
			for($y = 0; $y < $resY; ++$y){
				for($x = 0; $x < $resX; ++$x){
					if(self::isSolid(
						$normalized,
						($xCoordinates[$x] + $xCoordinates[$x + 1]) / 2.0,
						($yCoordinates[$y] + $yCoordinates[$y + 1]) / 2.0,
						($zCoordinates[$z] + $zCoordinates[$z + 1]) / 2.0
					)){
						$index = $z + ($y * $resZ) + ($x * $resZ * $resY);
						$storage[intdiv($index, 8)] |= 1 << ($index % 8);
					}
				}
			}
		}

		return new SerializableVoxelShape(
			new SerializableVoxelCells($resX, $resY, $resZ, array_values($storage)),
			$xCoordinates,
			$yCoordinates,
			$zCoordinates
		);
	}

	/**
	 * @param list<float> $values
	 * @return list<float>
	 */
	private static function sortedAxis(array $values) : array{
		$values = array_values(array_unique($values, SORT_REGULAR));
		sort($values, SORT_NUMERIC);
		return $values;
	}

	/**
	 * @param list<array{0: list<float>, 1: list<float>}> $boxes
	 */
	private static function isSolid(array $boxes, float $midX, float $midY, float $midZ) : bool{
		foreach($boxes as [$min, $max]){
			if(
				$midX >= $min[0] && $midX <= $max[0] &&
				$midY >= $min[1] && $midY <= $max[1] &&
				$midZ >= $min[2] && $midZ <= $max[2]
			){
				return true;
			}
		}

		return false;
	}

	protected function decodePayload() : void{
		$this->shapes = [];
		$count = $this->getUnsignedVarInt();
		for($i = 0; $i < $count; ++$i){
			$this->shapes[] = SerializableVoxelShape::read($this);
		}

		$this->names = [];
		$count = $this->getUnsignedVarInt();
		for($i = 0; $i < $count; ++$i){
			$name = $this->getString();
			$id = $this->getLShort();
			$this->names[$name] = $id;
		}

		$this->customShapeCount = $this->getLShort();
	}

	protected function encodePayload() : void{
		$this->putUnsignedVarInt(count($this->shapes));
		foreach($this->shapes as $shape){
			$shape->write($this);
		}
		$this->putUnsignedVarInt(count($this->names));
		foreach($this->names as $name => $id){
			$this->putString($name);
			$this->putLShort($id);
		}
		$this->putLShort($this->customShapeCount);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleVoxelShapes($this);
	}
}