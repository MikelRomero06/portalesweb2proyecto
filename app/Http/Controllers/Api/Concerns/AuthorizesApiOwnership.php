<?php

namespace App\Http\Controllers\Api\Concerns;

trait AuthorizesApiOwnership
{
    protected function isAdministrator(): bool
    {
        return request()->user()?->rol?->nombre === 'administrador';
    }

    protected function authorizeOwnerOrAdministrator(int|string $ownerId): void
    {
        abort_unless(
            $this->isAdministrator()
            || (string) request()->user()?->getAuthIdentifier() === (string) $ownerId,
            404
        );
    }
}
