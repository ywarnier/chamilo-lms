<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Sis;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Server-side SIS access: 404 while disabled, then role checks.
 */
final readonly class SisAccess
{
    public function __construct(
        private SisConfig $sisConfig,
        private Security $security,
    ) {}

    public function denyUnlessEnabled(): void
    {
        if (!$this->sisConfig->isEnabled()) {
            throw new NotFoundHttpException();
        }
    }

    public function denyUnlessManager(): void
    {
        $this->denyUnlessEnabled();
        if (!$this->security->isGranted('ROLE_ADMIN') && !$this->security->isGranted('ROLE_SIS_MANAGER')) {
            throw new AccessDeniedHttpException();
        }
    }

    public function denyUnlessSalaries(): void
    {
        $this->denyUnlessEnabled();
        if (!$this->security->isGranted('ROLE_ADMIN') && !$this->security->isGranted('ROLE_SIS_SALARIES')) {
            throw new AccessDeniedHttpException();
        }
    }
}
