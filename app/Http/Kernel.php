<?php

declare(strict_types=1);

namespace Pda\Http;

use Pda\Infrastructure\Logger;
use Pda\Testing\RunnerApi;
use Throwable;

final readonly class Kernel
{
    /** Guards against DNS rebinding: the application is meant for this computer only. */
    private const ALLOWED_HOSTS = ['127.0.0.1', 'localhost', '[::1]'];

    private const SECURITY_HEADERS = [
        'Content-Security-Policy' => "default-src 'self'; object-src 'none'; base-uri 'none'; "
            . "form-action 'self'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        // Not "no-referrer": browsers would then send "Origin: null" with our own forms.
        'Referrer-Policy' => 'same-origin',
        'Cross-Origin-Opener-Policy' => 'same-origin',
    ];

    public function __construct(
        private Router $router,
        private View $view,
        private Logger $logger,
        private RunnerApi $runnerApi,
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            $hostName = preg_replace('/:\d{1,5}$/D', '', strtolower($request->host));
            if (!in_array($hostName, self::ALLOWED_HOSTS, true)) {
                throw new HttpError(421);
            }
            // The runner authenticates with its own token, not with the form protection.
            $response = str_starts_with($request->path, '/internal/')
                ? $this->runnerApi->handle($request, time())
                : $this->router->dispatch($request);
        } catch (HttpError $error) {
            $response = $this->errorResponse($error->status)->withHeaders($error->headers);
        } catch (Throwable $exception) {
            $this->logger->error($exception);
            $response = $this->errorResponse(500);
        }

        return $response->withHeaders(self::SECURITY_HEADERS);
    }

    private function errorResponse(int $status): Response
    {
        [$title, $message] = match ($status) {
            403 => ['Požadavek odmítnut', 'Stránka formuláře byla zastaralá nebo požadavek přišel odjinud. '
                . 'Vraťte se zpět, obnovte stránku a zkuste to znovu.'],
            404 => ['Stránka nenalezena', 'Na této adrese nic není. Zkontrolujte odkaz nebo přejděte na přehled.'],
            405 => ['Nepovolená metoda', 'Tato adresa zvolený způsob požadavku nepřijímá.'],
            421 => ['Nepovolená adresa', 'Akademii otevírejte přes http://127.0.0.1 nebo http://localhost.'],
            default => ['Chyba aplikace', 'Něco se pokazilo. Podrobnosti jsou v logu aplikace.'],
        };

        try {
            return $this->view->render(
                'errors/error.latte',
                ['title' => $title, 'message' => $message, 'active' => null],
                $status,
            );
        } catch (Throwable $exception) {
            $this->logger->error($exception);

            return new Response($status, "$title. $message", ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
    }
}
