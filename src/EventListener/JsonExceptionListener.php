<?php

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class JsonExceptionListener
{
    public function __construct(private readonly ?LoggerInterface $logger = null)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $headers = $exception->getHeaders();
            $message = match (true) {
                $exception instanceof MethodNotAllowedHttpException => sprintf(
                    'Méthode %s non autorisée sur cette route. Méthodes autorisées : %s.',
                    $event->getRequest()->getMethod(),
                    $headers['Allow'] ?? '',
                ),
                $exception instanceof NotFoundHttpException => sprintf(
                    'Aucune route ne correspond à %s %s.',
                    $event->getRequest()->getMethod(),
                    $event->getRequest()->getPathInfo(),
                ),
                default => $exception->getMessage(),
            };
        } else {
            $this->logger?->error($exception->getMessage(), ['exception' => $exception]);
            $status = Response::HTTP_INTERNAL_SERVER_ERROR;
            $headers = [];
            $message = 'Une erreur interne est survenue.';
        }

        $event->setResponse(new JsonResponse(
            ['error' => Response::$statusTexts[$status] ?? 'Error', 'message' => $message],
            $status,
            $headers,
        ));
    }
}
