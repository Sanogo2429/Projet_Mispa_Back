<?php

namespace App\EventSubscriber;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;

class RateLimitSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private RateLimiterFactory $anonymousApiLimiter,
        private RateLimiterFactory $authenticatedApiLimiter,
        private Security $security
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => 'onKernelRequest',
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        // On n'applique le limiteur que sur les routes commençant par /api
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $user = $this->security->getUser();

        // Choix du limiteur selon si l'utilisateur est connecté ou non
        if ($user) {
            $limiter = $this->authenticatedApiLimiter->create($user->getUserIdentifier());
        } else {
            $limiter = $this->anonymousApiLimiter->create($request->getClientIp());
        }

        // Si la limite est dépassée, on lance une exception 429
        if (!$limiter->consume(1)->isAccepted()) {
            throw new TooManyRequestsHttpException();
        }
    }
}