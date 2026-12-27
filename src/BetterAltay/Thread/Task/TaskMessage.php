<?php

/*
 * BetterAltay - Minecraft: Bedrock Edition server software
 * https://github.com/BetterAltayBedrock/BetterAltay
 *
 * Developed and maintained by the BetterAltay contributors.
 *
 * SPDX-License-Identifier: LGPL-3.0-or-later
 * See the LICENSE file for the full license text.
 */

declare(strict_types=1);

namespace BetterAltay\Thread\Task;

/** A message of a worker about one of its tasks. It travels as an array, because parallel does not send objects. */
final readonly class TaskMessage
{
    private function __construct(public TaskMessageType $type, public int $taskId, public mixed $content) {}

    /**
     * @return array{int, int, mixed}
     */
    public static function encode(TaskMessageType $type, int $taskId, mixed $content): array
    {
        return [$type->value, $taskId, $content];
    }

    /**
     * @param array{int, int, mixed} $encoded
     */
    public static function decode(array $encoded): self
    {
        return new self(TaskMessageType::from($encoded[0]), $encoded[1], $encoded[2]);
    }
}
