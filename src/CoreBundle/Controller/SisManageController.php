<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace Chamilo\CoreBundle\Controller;

use Chamilo\CoreBundle\Sis\SisAccess;
use Chamilo\CoreBundle\Sis\SisConfig;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Student Information System pages under /sis.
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
        'reports' => ['title' => 'Reports', 'icon' => 'tracking'],
    ];

    public function __construct(
        private readonly SisConfig $sisConfig,
        private readonly SisAccess $sisAccess,
        private readonly TranslatorInterface $translator,
    ) {}

    #[Route('/sis', name: 'sis_manage', methods: ['GET'])]
    #[Route(
        '/sis/{section}',
        name: 'sis_manage_section',
        requirements: ['section' => 'people|salaries|costs|planning|reports'],
        methods: ['GET'],
    )]
    #[Route(
        '/sis/{path}',
        name: 'sis_manage_spa',
        requirements: ['path' => '.+'],
        methods: ['GET'],
    )]
    public function spa(?string $section = null, ?string $path = null): Response
    {
        $target = $path ?? $section;
        if (\is_string($target) && str_starts_with($target, 'salaries')) {
            $this->sisAccess->denyUnlessSalaries();
        } else {
            $this->sisAccess->denyUnlessManager();
        }
        session_write_close();

        return $this->render('@ChamiloCore/Layout/no_layout.html.twig', ['content' => '']);
    }

    #[Route('/sis-data', name: 'sis_manage_data', methods: ['GET'])]
    public function data(): JsonResponse
    {
        $this->sisAccess->denyUnlessManager();
        session_write_close();

        $sections = [];
        foreach (self::SECTIONS as $key => $section) {
            $sections[] = [
                'key' => $key,
                'title' => $this->translator->trans($section['title']),
                'icon' => $section['icon'],
            ];
        }

        $availablePacks = [];
        foreach ($this->sisConfig->getAvailablePacks() as $code => $label) {
            $availablePacks[$code] = $this->translator->trans($label);
        }

        return $this->json([
            'countryPack' => $this->translatePack($this->sisConfig->getActiveCountryPack()),
            'availablePacks' => $availablePacks,
            'sections' => $sections,
        ]);
    }

    /**
     * Pack files store English source strings, the same keys as the rest of the SIS UI.
     *
     * @param array<string, mixed> $pack
     *
     * @return array<string, mixed>
     */
    private function translatePack(array $pack): array
    {
        if (isset($pack['label']) && \is_string($pack['label'])) {
            $pack['label'] = $this->translator->trans($pack['label']);
        }

        if (isset($pack['staff_fields']) && \is_array($pack['staff_fields'])) {
            foreach ($pack['staff_fields'] as $key => $label) {
                if (\is_string($label)) {
                    $pack['staff_fields'][$key] = $this->translator->trans($label);
                }
            }
        }

        if (
            isset($pack['student_id'])
            && \is_array($pack['student_id'])
            && isset($pack['student_id']['label'])
            && \is_string($pack['student_id']['label'])
        ) {
            $pack['student_id']['label'] = $this->translator->trans($pack['student_id']['label']);
        }

        if (isset($pack['reports']) && \is_array($pack['reports'])) {
            foreach ($pack['reports'] as $key => $label) {
                if (\is_string($label)) {
                    $pack['reports'][$key] = $this->translator->trans($label);
                }
            }
        }

        if (isset($pack['payroll']) && \is_array($pack['payroll'])) {
            foreach (['period', 'social_security_office'] as $field) {
                if (isset($pack['payroll'][$field]) && \is_string($pack['payroll'][$field])) {
                    $pack['payroll'][$field] = $this->translator->trans($pack['payroll'][$field]);
                }
            }
        }

        return $pack;
    }
}
