<?php

namespace App\EventListener;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\HttpFoundation\RequestStack;

/** Après 5 échecs pour un même compte depuis une même adresse, la connexion est bloquée 10 minutes. */
final class LoginThrottle
{
    private const MAX = 5;
    private const MINUTES = 10;

    public function __construct(private readonly CacheItemPoolInterface $cache, private readonly RequestStack $requests)
    {
    }

    // priorité haute : la limite est vérifiée avant le mot de passe
    #[AsEventListener(priority: 2080)]
    public function check(CheckPassportEvent $event): void
    {
        $request = $this->requests->getMainRequest();
        $badge = $event->getPassport()->getBadge(UserBadge::class);
        if ($request?->isMethod('POST') && $badge instanceof UserBadge && $this->failures($request, $badge->getUserIdentifier())->get() >= self::MAX) {
            throw new TooManyLoginAttemptsAuthenticationException(self::MINUTES);
        }
    }

    #[AsEventListener]
    public function failed(LoginFailureEvent $event): void
    {
        if ($event->getException() instanceof TooManyLoginAttemptsAuthenticationException) {
            return;
        }
        $badge = $event->getPassport()?->getBadge(UserBadge::class);
        if ($badge instanceof UserBadge) {
            $item = $this->failures($event->getRequest(), $badge->getUserIdentifier());
            $this->cache->save($item->set((int) $item->get() + 1)->expiresAfter(self::MINUTES * 60));
        }
    }

    private function failures(Request $request, string $user): \Psr\Cache\CacheItemInterface
    {
        return $this->cache->getItem('connexion.'.hash('sha256', $request->getClientIp().'|'.mb_strtolower($user)));
    }
}
