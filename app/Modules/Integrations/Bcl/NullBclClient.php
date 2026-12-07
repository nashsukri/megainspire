<?php

namespace App\Modules\Integrations\Bcl;

use App\Modules\Integrations\Bcl\Contracts\BclClient;

/** Phase 1 implementation: URL-based integration only, no remote calls. */
class NullBclClient implements BclClient
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function fetchEvent(string $bclReference): ?array
    {
        return null;
    }
}
