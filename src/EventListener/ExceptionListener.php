<?php

namespace App\EventListener;

use App\Exception\InvalidStatusException;
use App\Exception\TaskNotFoundException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;


#[AsEventListener(event: KernelEvents::EXCEPTION, method: 'onKernelException')]
class ExceptionListener
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $statusCode = match (true) {
            $exception instanceof TaskNotFoundException => 404,
            $exception instanceof InvalidStatusException => 400,
            $exception instanceof \InvalidArgumentException => 400,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };

        $this->logger->error('Необработанное исключение', [
            'message' => $exception->getMessage(),
            'class' => get_class($exception),
        ]);

        $payload = [
            'error' => $exception->getMessage(),
        ];

        if ($statusCode >= 500) {
            $payload['error'] = 'Внутренняя ошибка сервера';
        }

        $event->setResponse(new JsonResponse($payload, $statusCode));
    }
}
