<?php

namespace OwlConcept\MenuBundle\Twig;

use OwlConcept\MenuBundle\Model\MenuView;
use OwlConcept\MenuBundle\Service\MenuService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class OwlMenuTwigExtension extends AbstractExtension
{
    public function __construct(
        private readonly MenuService $menuService,
        private readonly string $collapseStorage = 'localStorage',
        private readonly string $cssClassPrefix = 'owl-menu',
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('owl_menu', [$this, 'getMenu']),
            new TwigFunction('owl_menu_breadcrumb', [$this, 'getBreadcrumb']),
            new TwigFunction('owl_menu_is_active', [$this, 'isActive']),
            new TwigFunction('owl_menu_icon', [$this, 'renderIcon'], ['is_safe' => ['html']]),
            new TwigFunction('owl_menu_prefix', [$this, 'getPrefix']),
        ];
    }

    public function getMenu(string $id): ?MenuView
    {
        return $this->menuService->getMenu($id);
    }

    /**
     * @return array<array{key: string, label: string, url: string|null}>
     */
    public function getBreadcrumb(string $id): array
    {
        $menu = $this->menuService->getMenu($id);

        if ($menu === null) {
            return [];
        }

        return $menu->getBreadcrumb();
    }

    public function isActive(string $itemKey): bool
    {
        foreach ($this->menuService->getMenus() as $menu) {
            if ($menu->activeItem !== null && $menu->activeItem->key === $itemKey) {
                return true;
            }
        }

        return false;
    }

    public function renderIcon(string $iconName): string
    {
        return $this->menuService->renderIcon($iconName);
    }

    public function getPrefix(): string
    {
        return $this->cssClassPrefix;
    }
}
