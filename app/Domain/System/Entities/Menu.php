<?php

declare(strict_types=1);

namespace App\Domain\System\Entities;

use App\Domain\System\ValueObjects\MenuId;
use App\Domain\System\ValueObjects\Status;
use DateTimeImmutable;

/**
 * 菜单实体
 */
class Menu
{
    public const int TYPE_DIRECTORY = 1;
    public const int TYPE_MENU = 2;

    private ?MenuId $id = null;
    private MenuId $parentId;
    private string $code;
    private string $name;
    private string $path;
    private string $component;
    private string $icon;
    private int $sort;
    private int $type;
    private Status $status;
    private ?DateTimeImmutable $createdAt = null;
    private ?DateTimeImmutable $updatedAt = null;

    /** @var Menu[] 子菜单 */
    private array $children = [];

    public function __construct(
        string $code,
        string $name,
        ?MenuId $parentId = null,
        string $path = '',
        string $component = '',
        string $icon = '',
        int $sort = 0,
        int $type = self::TYPE_MENU,
        ?Status $status = null
    ) {
        $this->code = $code;
        $this->name = $name;
        $this->parentId = $parentId ?? new MenuId(0);
        $this->path = $path;
        $this->component = $component;
        $this->icon = $icon;
        $this->sort = $sort;
        $this->type = $type;
        $this->status = $status ?? Status::enabled();
    }

    public function getId(): ?MenuId
    {
        return $this->id;
    }

    public function setId(MenuId $id): void
    {
        $this->id = $id;
    }

    public function getParentId(): MenuId
    {
        return $this->parentId;
    }

    public function setParentId(MenuId $parentId): void
    {
        $this->parentId = $parentId;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): void
    {
        $this->code = $code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    public function getComponent(): string
    {
        return $this->component;
    }

    public function setComponent(string $component): void
    {
        $this->component = $component;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): void
    {
        $this->icon = $icon;
    }

    public function getSort(): int
    {
        return $this->sort;
    }

    public function setSort(int $sort): void
    {
        $this->sort = $sort;
    }

    public function getType(): int
    {
        return $this->type;
    }

    public function setType(int $type): void
    {
        $this->type = $type;
    }

    public function isDirectory(): bool
    {
        return $this->type === self::TYPE_DIRECTORY;
    }

    public function isMenu(): bool
    {
        return $this->type === self::TYPE_MENU;
    }

    public function getStatus(): Status
    {
        return $this->status;
    }

    public function enable(): void
    {
        $this->status = Status::enabled();
    }

    public function disable(): void
    {
        $this->status = Status::disabled();
    }

    public function isEnabled(): bool
    {
        return $this->status->isEnabled();
    }

    public function isRoot(): bool
    {
        return $this->parentId->isRoot();
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    /**
     * @return Menu[]
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    /**
     * @param Menu[] $children
     */
    public function setChildren(array $children): void
    {
        $this->children = $children;
    }

    public function addChild(Menu $child): void
    {
        $this->children[] = $child;
    }
}
