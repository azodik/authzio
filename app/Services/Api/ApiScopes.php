<?php

namespace App\Services\Api;

use App\Enums\OrgPermission;

class ApiScopes
{
    /**
     * @return list<string>
     */
    public function all(): array
    {
        return array_values(array_unique([
            ...OrgPermission::allSlugs(),
            'api.manage',
            'api.read',
            'api.write',
            '*',
        ]));
    }

    /**
     * @return list<string>
     */
    public function granular(): array
    {
        return array_values(array_unique([
            ...OrgPermission::allSlugs(),
            'api.manage',
            '*',
        ]));
    }

    /**
     * @param  list<string>  $scopes
     */
    public function allows(array $scopes, string $permission): bool
    {
        if (in_array('*', $scopes, true) || in_array('api.manage', $scopes, true)) {
            return true;
        }

        return in_array($permission, $scopes, true);
    }

    /**
     * @param  list<string>  $scopes
     */
    public function hasGranular(array $scopes): bool
    {
        foreach ($scopes as $scope) {
            if (in_array($scope, $this->granular(), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function normalize(mixed $scopes): array
    {
        if (! is_array($scopes)) {
            return [];
        }

        $allowed = $this->all();
        $result = [];

        foreach ($scopes as $scope) {
            if (is_string($scope) && in_array($scope, $allowed, true)) {
                $result[] = $scope;
            }
        }

        return array_values(array_unique($result));
    }
}
