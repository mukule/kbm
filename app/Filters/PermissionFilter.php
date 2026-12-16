<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Usage in routes:  ['filter' => 'permission:staff.view']
 *                   ['filter' => 'permission:finance.view,production.view']  (any of)
 *
 * Also requires a valid login, so it can be used on its own.
 */
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if ($response = Auth::requireLogin($request)) {
            return $response;
        }

        $required = array_filter((array) $arguments);

        if ($required === []) {
            // A route declared with 'permission' and no names is a mistake: deny.
            log_message('error', 'PermissionFilter used without permission names on ' . $request->getUri()->getPath());
        } elseif (service('authz')->can(...$required)) {
            return null;
        }

        $message = 'You do not have permission to access that page.';

        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON(['error' => $message]);
        }

        return redirect()->to('/home')->with('error', $message);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
