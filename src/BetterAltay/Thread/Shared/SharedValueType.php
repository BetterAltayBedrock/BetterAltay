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

namespace BetterAltay\Thread\Shared;

/** What a value that parallel cannot copy by itself is sent as. */
enum SharedValueType: int
{
    /** An ordinary object, serialized. The other thread gets a copy. */
    case SerializedObject = 0;
    /** A Threaded object. The other thread gets a handle of the same object. */
    case ThreadedObject = 1;
    /** An array that is a property of a Threaded object. The other thread gets a handle of the same array. */
    case SharedArray = 2;
    /** An array of the script that looks like one of these, for example because a client chose its keys. */
    case PlainArray = 3;
}
