<?php

namespace App\Services;

/**
 * Shared values for the active grave-block stacking workflow.
 */
final class GraveBlockStackingPolicy
{
    public const MAX_BURIALS_PER_BLOCK = 3;

    public const MINIMUM_YEARS_BETWEEN_BURIALS = 3;
}
