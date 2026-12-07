<?php

namespace App\Modules\Integrations\Bcl\Contracts;

/**
 * Contract for a future BCL.my API client.
 *
 * IMPORTANT: No BCL API endpoints, authentication scheme or webhook payloads are assumed here.
 * Implement a concrete client only after official BCL.my documentation and credentials are provided,
 * then bind it in AppServiceProvider in place of NullBclClient.
 */
interface BclClient
{
    /** Whether a live API integration is configured and available. */
    public function isAvailable(): bool;

    /**
     * Fetch remote event information for a BCL event reference.
     *
     * @return array<string, mixed>|null null when unavailable
     */
    public function fetchEvent(string $bclReference): ?array;
}
