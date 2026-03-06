<?php

namespace OwlConcept\MenuBundle\Builder;

use OwlConcept\MenuBundle\Model\MenuGroup;
use OwlConcept\MenuBundle\Model\MenuItem;

class GroupBuilder
{
    /** @var array<MenuItem|string> */
    private array $items = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        private readonly string $key,
        private readonly string $label,
        private readonly array $options = [],
    ) {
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

    public function addDivider(): self
    {
        $this->items[] = 'divider';

        return $this;
    }

    public function build(): MenuGroup
    {
        // Filter out divider strings to get only MenuItem instances for the group
        $menuItems = array_values(array_filter(
            $this->items,
            fn ($item) => $item instanceof MenuItem
        ));

        return new MenuGroup(
            key: $this->key,
            label: $this->label,
            icon: $this->options['icon'] ?? null,
            roles: $this->options['roles'] ?? [],
            items: $menuItems,
            position: $this->options['position'] ?? 'default',
        );
    }
}
