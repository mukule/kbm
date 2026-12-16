<?php

namespace App\Debug;

use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Exceptions as ExceptionsConfig;
use Throwable;

/**
 * Wraps the framework handler so that error details (exception class, message,
 * file, line, stack trace) are only given out when debugging is on, which
 * app/Config/Boot/development.php allows only for direct local requests.
 *
 * Without this, a JSON/AJAX request in the development environment gets the
 * full trace even through a tunnel such as ngrok.
 */
class LocalOnlyExceptionHandler implements ExceptionHandlerInterface
{
    public function __construct(private ExceptionsConfig $config)
    {
    }

    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode
    ): void {
        $inner = new ExceptionHandler($this->config);

        if (CI_DEBUG) {
            $inner->handle($exception, $request, $response, $statusCode, $exitCode);

            return;
        }

        $notFound = $statusCode === 404 || $exception instanceof PageNotFoundException;
        $message  = $notFound ? 'The page you requested was not found.' : 'Something went wrong. Please try again.';

        // Browser pages: the framework's production view (display_errors is off);
        // a 404 keeps its page but with a generic message.
        if (str_contains($request->getHeaderLine('accept'), 'text/html') || is_cli()) {
            $inner->handle(
                $notFound ? new PageNotFoundException($message) : $exception,
                $request,
                $response,
                $statusCode,
                $exitCode
            );

            return;
        }

        if ($statusCode < 400 || $statusCode > 599) {
            $statusCode = 500;
        }

        if (! headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=UTF-8');
        }

        echo json_encode(['status' => $statusCode, 'error' => $message]);

        if (ENVIRONMENT !== 'testing') {
            exit($exitCode);
        }
    }
}
