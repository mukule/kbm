<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * For pages only guests should see (login, register).
 * A logged-in user is sent to their landing page instead.
 */
class Guest implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authz = service('authz');

        if ($authz->check()) {
            return redirect()->to('/home');
        }

        // Stale or revoked login left in the session: clear it quietly.
        if ($authz->hasSessionLogin()) {
            $authz->revoke();
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
