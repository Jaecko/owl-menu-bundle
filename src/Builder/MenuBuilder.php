<?php

namespace OwlConcept\MenuBundle\Builder;

use OwlConcept\MenuBundle\Model\MenuGroup;
use OwlConcept\MenuBundle\Model\MenuItem;
use OwlConcept\MenuBundle\Model\MenuView;
use OwlConcept\MenuBundle\Service\MenuService;

class MenuBuilder
{
    /** @var array<MenuItem|MenuGroup|string> */
    private array $items = [];
    private string $id = '';
    private bool $collapsible = false;
    private bool $activeAuto = true;
    private ?string $activeItemKey = null;

    public function __construct(
        private readonly MenuService $menuService,
        private readonly string $cssClassPrefix = 'owl-menu',
    ) {
    }

    public function create(string $id): self
    {
        $this->id = $id;
        $this->items = [];
        $this->collapsible = false;
        $this->activeAuto = true;
        $this->activeItemKey = null;

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function addItem(string $key, string $label, string $url, array $options = []): self
    {
        $this->items[] = new MenuItem(
            key: $key,
            label: $label,
            url: $url,
            icon: $options['icon'] ?? null,
            badge: $options['badge'] ?? null,
            badgeColor: $options['badge_color'] ?? null,
            roles: $options['roles'] ?? [],
            position: $options['position'] ?? 'default',
            target: $options['target'] ?? null,
            cssClass: $options['css_class'] ?? null,
            dividerBefore: $options['divider_before'] ?? false,
            dividerAfter: $options['divider_after'] ?? false,
        );

        return $this;
    }

    /**
     * @param array<string, mixed> $options
     */
    public function addGroup(string $key, string $label, array $options = [], ?callable $callback = null): self
    {
        $groupBuilder = new GroupBuilder($key, $label, $options);

        if ($callback !== null) {
            $callback($groupBuilder);
        }

        $this->items[] = $groupBuilder->build();

        return $this;
    }

    public function addDivider(): self
    {
        $this->items[] = 'divider';

        return $this;
    }

    public function setCollapsible(bool $collapsible): self
    {
        $this->collapsible = $collapsible;

        return $this;
    }

    public function setActiveAuto(bool $activeAuto): self
    {
        $this->activeAuto = $activeAuto;

        return $this;
    }

    public function setActiveItem(string $key): self
    {
        $this->activeItemKey = $key;
        $this->activeAuto = false;

        return $this;
    }

    public function build(): MenuView
    {
        // 1. Filter by roles
        $filteredItems = $this->menuService->filterByRoles($this->items);

        // 2. Resolve active item
        $activeItem = null;
        $activePath = [];

        if ($this->activeItemKey !== null) {
            [$activeItem, $activePath] = $this->menuService->resolveActiveByKey($filteredItems, $this->activeItemKey);
        } elseif ($this->activeAuto) {
            [$activeItem, $activePath] = $this->menuService->resolveActiveByUrl($filteredItems);
        }

        // 3. Expand the group containing the active item
        foreach ($filteredItems as $item) {
            if ($item instanceof MenuGroup) {
                if ($item->hasActiveChild()) {
                    $item->setCollapsed(false);
                    $item->setActive(true);
                }
            }
        }

        // 4. Create MenuView
        $menuView = new MenuView(
            id: $this->id,
            items: $filteredItems,
            collapsible: $this->collapsible,
            activeItem: $activeItem,
            activePath: $activePath,
            cssClassPrefix: $this->cssClassPrefix,
        );

        // 5. Register in MenuService
        $this->menuService->registerMenu($this->id, $menuView);

        return $menuView;
    }
}
