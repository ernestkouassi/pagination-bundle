<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Twig;

use Oka\PaginationBundle\Pagination\Page;
use Oka\PaginationBundle\Pagination\PaginationManager;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFunction;

/**
 * @author Cedrick Oka Baidai <okacedrick@gmail.com>
 */
class PaginationExtension extends AbstractExtension implements GlobalsInterface
{
    private PaginationManager $paginationManager;

    public function __construct(PaginationManager $paginationManager)
    {
        $this->paginationManager = $paginationManager;
    }

    public function getGlobals(): array
    {
        return [
            'oka_pagination' => [
                'pages' => [],
            ],
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('paginate', [$this, 'renderCurrentPaginationView'], ['needs_environment' => true, 'is_safe' => ['html']]),
            new TwigFunction('paginate_*', [$this, 'renderView'], ['needs_environment' => true, 'is_safe' => ['html']]),
        ];
    }

    /**
     * Render current pagination widget view.
     */
    /**
     * @param array<string, mixed> $params
     */
    public function renderCurrentPaginationView(Environment $env, string $route, array $params = []): string
    {
        return $this->renderView($env, $this->getLocalGlobals($env)['current_manager_name'] ?? '_defaults', $route, $params);
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @throws \InvalidArgumentException
     */
    public function renderView(Environment $env, string $managerName, string $route, array $parameters = []): string
    {
        $globals = $this->getLocalGlobals($env);

        if (false === isset($globals['pages'][$managerName])) {
            throw new \InvalidArgumentException(sprintf('The configuration name "%s" is not found in twig global variables "oka_pagination.pages".', $managerName));
        }

        /** @var \Oka\PaginationBundle\Pagination\Configuration $configuration */
        $configuration = $this->paginationManager->getConfiguration($managerName);

        return $env->render($configuration->getTwig()['template'] ?? '@OkaPagination/widget/pagination.html.twig', [
            'route' => $route,
            'managerName' => $managerName,
            'parameters' => $parameters,
            'pageParameter' => $configuration->getQueryMappings()['page'],
            'context' => $globals['pages'][$managerName],
        ]);
    }

    /**
     * @return array{current_manager_name?: string, pages: array<string, Page>}
     */
    private function getLocalGlobals(Environment $env): array
    {
        return $env->getGlobals()['oka_pagination'];
    }
}
