<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when attempting to mutate or delete a rule belonging to a frozen rule version.
 */
class FrozenRuleVersionException extends RuntimeException
{
    public function __construct(string $version = 'unknown', ?string $ruleCode = null)
    {
        $target = $ruleCode ? "aturan {$ruleCode} pada versi {$version}" : "versi aturan {$version}";
        parent::__construct("Mutasi ditolak: {$target} sudah dibekukan (frozen).");
    }
}
