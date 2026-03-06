<?php

namespace OwlConcept\MenuBundle\Model;

class MenuGroup
{
    private bool $collapsed = true;
    private bool $active = false;

    /**
     * @param MenuItem[] $items
     * @param string[]   $roles
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ?string $icon = null,
        public readonly array $roles = [],
        public readonly array $items = [],
        public readonly string $position = 'default',
    ) {
    }

    public function isCollapsed(): bool
    {
        return $this->collapsed;
    }

    public function setCollapsed(bool $collapsed): void
    {
        $this->collapsed = $collapsed;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function hasActiveChild(): bool
    {
        foreach ($this->items as $item) {
            if ($item instanceof MenuItem && $item->isActive()) {
                return true;
            }
        }

        return false;
    }

    public function hasIcon(): bool
    {
        return $this->icon !== null && $this->icon !== '';
    }

    public function hasRoles(): bool
    {
        return count($this->roles) > 0;
    }

    /**
     * @return MenuItem[]
     */
    public function getFilteredItems(): array
    {
        return array_values(array_filter(
            $this->items,
            fn ($item) => $item instanceof MenuItem
        ));
    }

    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'icon' => $this->icon,
            'collapsed' => $this->collapsed,
            'active' => $this->active,
            'items' => array_map(
                fn (MenuItem $item) => $item->toArray(),
                $this->getFilteredItems()
            ),
        ];
    }
}
