<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\Status;
use DateTimeImmutable;

/**
 * 角色实体
 */
class Role
{
    private ?RoleId $id = null;
    private string $name;
    private string $description;
    private int $sort;
    private Status $status;
    private ?DateTimeImmutable $createdAt = null;
    private ?DateTimeImmutable $updatedAt = null;

    /** @var array<int> 权限ID列表 */
    private array $permissionIds = [];

    public function __construct(
        string $name,
        string $description = '',
        int $sort = 0,
        ?Status $status = null
    ) {
        $this->name = $name;
        $this->description = $description;
        $this->sort = $sort;
        $this->status = $status ?? Status::enabled();
    }

    public function getId(): ?RoleId
    {
        return $this->id;
    }

    public function setId(RoleId $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getSort(): int
    {
        return $this->sort;
    }

    public function setSort(int $sort): void
    {
        $this->sort = $sort;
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
     * @return array<int>
     */
    public function getPermissionIds(): array
    {
        return $this->permissionIds;
    }

    /**
     * @param array<int> $permissionIds
     */
    public function setPermissionIds(array $permissionIds): void
    {
        $this->permissionIds = $permissionIds;
    }
}
