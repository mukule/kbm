<?php

use App\Libraries\Authorization;

if (! function_exists('authz')) {
    function authz(): Authorization
    {
        return service('authz');
    }
}

if (! function_exists('can')) {
    /** True if the logged-in user has ANY of the given permissions. */
    function can(string ...$permissions): bool
    {
        return service('authz')->can(...$permissions);
    }
}

if (! function_exists('current_user')) {
    function current_user(): ?array
    {
        return service('authz')->user();
    }
}
