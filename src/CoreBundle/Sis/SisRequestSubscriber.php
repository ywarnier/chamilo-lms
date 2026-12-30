<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Sis;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * When the SIS is disabled, every /sis URL answers 404 before authentication,
 * so the area is indistinguishable from a path that does not exist.
 */
final readonly class SisRequestSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private SisConfig $sisConfig,
    ) {}

    public static function getSubscribedEvents(): array
    {
        // After RouterListener (32) and before the firewall (8).
        return [KernelEvents::REQUEST => ['onKernelRequest', 10]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || $this->sisConfig->isEnabled()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        if ('/sis' === $path || str_starts_with($path, '/sis/') || '/sis-data' === $path || str_starts_with($path, '/sis-data/')) {
            throw new NotFoundHttpException();
        }
    }
}
