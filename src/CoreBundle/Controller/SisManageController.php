<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Controller;

use Chamilo\CoreBundle\Sis\SisConfig;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Student Information System pages under /manage.
 *
 * The SPA shell is served here rather than from IndexController so a disabled
 * SIS, or a non-admin visitor, never receives the Vue application HTML.
 */
final class SisManageController extends BaseController
{
    /**
     * @var array<string, array{title: string, icon: string}>
     */
    public const SECTIONS = [
        'people' => ['title' => 'People management', 'icon' => 'account-group'],
        'salaries' => ['title' => 'Staff salaries', 'icon' => 'cash-multiple'],
        'costs' => ['title' => 'Training costs', 'icon' => 'calculator'],
        'planning' => ['title' => 'Training planning', 'icon' => 'agenda-event'],
    ];

    public function __construct(
        private readonly SisConfig $sisConfig,
        private readonly TranslatorInterface $translator,
    ) {}

    #[Route('/manage', name: 'sis_manage', methods: ['GET'])]
    #[Route(
        '/manage/{section}',
        name: 'sis_manage_section',
        requirements: ['section' => 'people|salaries|costs|planning'],
        methods: ['GET'],
    )]
    public function spa(?string $section = null): Response
    {
        $this->denyUnlessSisAdmin();
        session_write_close();

        return $this->render('@ChamiloCore/Layout/no_layout.html.twig', ['content' => '']);
    }

    #[Route('/manage-data', name: 'sis_manage_data', methods: ['GET'])]
    public function data(): JsonResponse
    {
        $this->denyUnlessSisAdmin();
        session_write_close();

        $pack = $this->sisConfig->getActiveCountryPack();
        $sections = [];
        foreach (self::SECTIONS as $key => $section) {
            $sections[] = [
                'key' => $key,
                'title' => $this->translator->trans($section['title']),
                'icon' => $section['icon'],
            ];
        }

        return $this->json([
            'countryPack' => $pack,
            'availablePacks' => $this->sisConfig->getAvailablePacks(),
            'sections' => $sections,
        ]);
    }

    private function denyUnlessSisAdmin(): void
    {
        if (!$this->sisConfig->isEnabled()) {
            throw new NotFoundHttpException();
        }

        if (!$this->isGranted('ROLE_ADMIN')) {
            throw new AccessDeniedHttpException();
        }
    }
}
