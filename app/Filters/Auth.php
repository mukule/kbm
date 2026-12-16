<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Requires a valid login. The user row is re-checked on every request:
 * an inactive user, or a session from before a password / role change,
 * is logged out here.
 */
class Auth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return self::requireLogin($request);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /**
     * @return ResponseInterface|null A response to stop the request, or null to continue.
     */
    public static function requireLogin(RequestInterface $request)
    {
        $authz = service('authz');

        if ($authz->check()) {
            return null;
        }

        $message = $authz->hasSessionLogin()
            ? 'Your session has ended. Please log in again.'
            : 'Please log in to continue.';

        // Clear a stale or revoked login, but keep the session for the flash message.
        $authz->revoke();

        if ($request->isAJAX()) {
            return service('response')->setStatusCode(401)->setJSON(['error' => $message]);
        }

        return redirect()->to('/login')->with('error', $message);
    }
}
