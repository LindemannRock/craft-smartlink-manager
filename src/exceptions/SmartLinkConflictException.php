<?php
/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\exceptions;

/**
 * The requested change needs a new transaction and a fresh link.
 *
 * @since 5.40.0
 */
final class SmartLinkConflictException extends \RuntimeException
{
}
