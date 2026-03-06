<?php

namespace OwlConcept\MenuBundle\Model;

class MenuItem
{
    private bool $active = false;

    /**
     * @param string[] $roles
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $url,
        public readonly ?string $icon = null,
        public readonly int|string|null $badge = null,
        public readonly ?string $badgeColor = null,
        public readonly array $roles = [],
        public readonly string $position = 'default',
        public readonly ?string $target = null,
        public readonly ?string $cssClass = null,
        public readonly bool $dividerBefore = false,
        public readonly bool $dividerAfter = false,
    ) {
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function hasIcon(): bool
    {
        return $this->icon !== null && $this->icon !== '';
    }

    public function hasBadge(): bool
    {
        return $this->badge !== null;
    }

    public function hasRoles(): bool
    {
        return count($this->roles) > 0;
    }

    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'url' => $this->url,
            'icon' => $this->icon,
            'badge' => $this->badge,
            'active' => $this->active,
            'position' => $this->position,
        ];
    }
}
