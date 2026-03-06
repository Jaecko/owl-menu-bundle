<?php

namespace OwlConcept\MenuBundle\Service;

use OwlConcept\MenuBundle\Model\MenuGroup;
use OwlConcept\MenuBundle\Model\MenuItem;
use OwlConcept\MenuBundle\Model\MenuView;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class MenuService
{
    /** @var array<string, MenuView> */
    private array $menus = [];

    private ?object $settingsService = null;

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly string $activeDetection = 'auto',
        private readonly string $iconPrefix = 'bi bi-',
    ) {
    }

    // ──────────────────────────────────────────────
    //  Registry
    // ──────────────────────────────────────────────

    public function registerMenu(string $id, MenuView $menu): void
    {
        $this->menus[$id] = $menu;
    }

    public function getMenu(string $id): ?MenuView
    {
        return $this->menus[$id] ?? null;
    }

    /**
     * @return array<string, MenuView>
     */
    public function getMenus(): array
    {
        return $this->menus;
    }

    // ──────────────────────────────────────────────
    //  Role filtering
    // ──────────────────────────────────────────────

    /**
     * @param array<MenuItem|MenuGroup|string> $items
     * @return array<MenuItem|MenuGroup|string>
     */
    public function filterByRoles(array $items): array
    {
        $filtered = [];

        foreach ($items as $item) {
            if ($item === 'divider') {
                $filtered[] = $item;
                continue;
            }

            // Check item-level roles
            if ($item->hasRoles() && !$this->isGrantedAny($item->roles)) {
                continue;
            }

            // For groups, filter child items too
            if ($item instanceof MenuGroup) {
                $filteredChildren = $this->filterGroupItems($item);

                // Skip empty groups
                if (count($filteredChildren) === 0) {
                    continue;
                }

                // Rebuild group with filtered items
                $filtered[] = new MenuGroup(
                    key: $item->key,
                    label: $item->label,
                    icon: $item->icon,
                    roles: $item->roles,
                    items: $filteredChildren,
                    position: $item->position,
                );

                continue;
            }

            $filtered[] = $item;
        }

        return $filtered;
    }

    /**
     * @return MenuItem[]
     */
    private function filterGroupItems(MenuGroup $group): array
    {
        $filtered = [];

        foreach ($group->items as $item) {
            if (!$item instanceof MenuItem) {
                continue;
            }

            if ($item->hasRoles() && !$this->isGrantedAny($item->roles)) {
                continue;
            }

            $filtered[] = $item;
        }

        return $filtered;
    }

    /**
     * @param string[] $roles
     */
    private function isGrantedAny(array $roles): bool
    {
        foreach ($roles as $role) {
            try {
                if ($this->authorizationChecker->isGranted($role)) {
                    return true;
                }
            } catch (\Exception) {
                // No token available (CLI, etc.) — deny access
                continue;
            }
        }

        return false;
    }

    // ──────────────────────────────────────────────
    //  Active detection
    // ──────────────────────────────────────────────

    /**
     * Resolve active item by matching the current URL.
     *
     * @param array<MenuItem|MenuGroup|string> $items
     * @return array{0: MenuItem|null, 1: array<array{key: string, label: string, url: string|null}>}
     */
    public function resolveActiveByUrl(array $items): array
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request === null) {
            return [null, []];
        }

        $currentPath = $request->getPathInfo();
        $bestScore = 0;
        $bestItem = null;
        $bestPath = [];

        foreach ($items as $item) {
            if ($item === 'divider') {
                continue;
            }

            if ($item instanceof MenuGroup) {
                foreach ($item->items as $child) {
                    if (!$child instanceof MenuItem) {
                        continue;
                    }

                    $score = $this->scoreUrl($currentPath, $child->url);

                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestItem = $child;
                        $bestPath = [
                            ['key' => $item->key, 'label' => $item->label, 'url' => null],
                            ['key' => $child->key, 'label' => $child->label, 'url' => $child->url],
                        ];
                    }
                }

                continue;
            }

            if ($item instanceof MenuItem) {
                $score = $this->scoreUrl($currentPath, $item->url);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestItem = $item;
                    $bestPath = [
                        ['key' => $item->key, 'label' => $item->label, 'url' => $item->url],
                    ];
                }
            }
        }

        if ($bestItem !== null) {
            $bestItem->setActive(true);
        }

        return [$bestItem, $bestPath];
    }

    /**
     * Resolve active item by key (manual mode).
     *
     * @param array<MenuItem|MenuGroup|string> $items
     * @return array{0: MenuItem|null, 1: array<array{key: string, label: string, url: string|null}>}
     */
    public function resolveActiveByKey(array $items, string $key): array
    {
        foreach ($items as $item) {
            if ($item === 'divider') {
                continue;
            }

            if ($item instanceof MenuGroup) {
                foreach ($item->items as $child) {
                    if ($child instanceof MenuItem && $child->key === $key) {
                        $child->setActive(true);

                        return [$child, [
                            ['key' => $item->key, 'label' => $item->label, 'url' => null],
                            ['key' => $child->key, 'label' => $child->label, 'url' => $child->url],
                        ]];
                    }
                }

                continue;
            }

            if ($item instanceof MenuItem && $item->key === $key) {
                $item->setActive(true);

                return [$item, [
                    ['key' => $item->key, 'label' => $item->label, 'url' => $item->url],
                ]];
            }
        }

        return [null, []];
    }

    /**
     * Score a URL match. Exact match = 100, prefix match = URL length, no match = 0.
     */
    private function scoreUrl(string $currentPath, string $itemUrl): int
    {
        if ($currentPath === $itemUrl) {
            return 100;
        }

        if (str_starts_with($currentPath, $itemUrl) && $itemUrl !== '/') {
            return strlen($itemUrl);
        }

        return 0;
    }

    // ──────────────────────────────────────────────
    //  Icon helper
    // ──────────────────────────────────────────────

    public function getIconPrefix(): string
    {
        return $this->iconPrefix;
    }

    public function renderIcon(string $iconName): string
    {
        return sprintf('<i class="%s%s"></i>', $this->iconPrefix, $iconName);
    }

    // ──────────────────────────────────────────────
    //  Optional owl-settings integration
    // ──────────────────────────────────────────────

    public function setSettingsService(?object $settingsService): void
    {
        $this->settingsService = $settingsService;
    }

    public function isSidebarCollapsed(string $menuId): bool
    {
        if ($this->settingsService === null) {
            return false;
        }

        try {
            return (bool) $this->settingsService->get('owl_menu.collapsed.' . $menuId, false);
        } catch (\Exception) {
            return false;
        }
    }

    public function setSidebarCollapsed(string $menuId, bool $collapsed): void
    {
        if ($this->settingsService === null) {
            return;
        }

        try {
            $this->settingsService->set('owl_menu.collapsed.' . $menuId, $collapsed);
        } catch (\Exception) {
            // Silently ignore if settings bundle is not properly configured
        }
    }
}
