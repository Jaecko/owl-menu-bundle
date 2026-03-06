<?php

namespace OwlConcept\MenuBundle\Model;

class MenuView
{
    /**
     * @param array<MenuItem|MenuGroup|string> $items       Items, groups, and 'divider' strings
     * @param array<array{key: string, label: string, url: string|null}> $activePath Breadcrumb path
     * @param array<string, mixed>             $options     Extra options
     */
    public function __construct(
        public readonly string $id,
        public readonly array $items = [],
        public readonly bool $collapsible = false,
        public readonly ?MenuItem $activeItem = null,
        public readonly array $activePath = [],
        public readonly string $cssClassPrefix = 'owl-menu',
        public readonly array $options = [],
    ) {
    }

    /**
     * @return array<MenuItem|MenuGroup|string>
     */
    public function getMainItems(): array
    {
        return array_values(array_filter($this->items, function ($item) {
            if ($item === 'divider') {
                return true;
            }

            return $item->position === 'default';
        }));
    }

    /**
     * @return array<MenuItem|MenuGroup>
     */
    public function getBottomItems(): array
    {
        return array_values(array_filter($this->items, function ($item) {
            if ($item === 'divider') {
                return false;
            }

            return $item->position === 'bottom';
        }));
    }

    /**
     * @return array<array{key: string, label: string, url: string|null}>
     */
    public function getBreadcrumb(): array
    {
        return $this->activePath;
    }

    public function hasBreadcrumb(): bool
    {
        return count($this->activePath) > 0;
    }

    public function hasBottomItems(): bool
    {
        return count($this->getBottomItems()) > 0;
    }

    public function getJsonConfig(): string
    {
        return json_encode([
            'id' => $this->id,
            'collapsible' => $this->collapsible,
            'prefix' => $this->cssClassPrefix,
            'activeKey' => $this->activeItem?->key,
        ], JSON_THROW_ON_ERROR);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'collapsible' => $this->collapsible,
            'activeItem' => $this->activeItem?->toArray(),
            'breadcrumb' => $this->activePath,
            'items' => array_map(function ($item) {
                if ($item === 'divider') {
                    return ['type' => 'divider'];
                }

                $data = $item->toArray();
                $data['type'] = $item instanceof MenuGroup ? 'group' : 'item';

                return $data;
            }, $this->items),
        ];
    }
}
