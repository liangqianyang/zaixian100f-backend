<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;

/**
 * 角色实体
 */
class Role implements OperationLogSubjectInterface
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
        $this->assertNotBlank($name, '角色名称');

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
        if ($this->id !== null) {
            throw new \LogicException('角色ID不能重复设置');
        }

        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->assertNotBlank($name, '角色名称');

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
     * @param  array<int>  $permissionIds
     */
    public function setPermissionIds(array $permissionIds): void
    {
        $this->permissionIds = $permissionIds;
    }

    public function operationLogBusinessDomain(): BusinessDomain
    {
        return BusinessDomain::SYSTEM;
    }

    public function operationLogBusinessType(): string
    {
        return 'role';
    }

    public function operationLogTargetType(): string
    {
        return 'role';
    }

    public function operationLogTargetLabel(): string
    {
        return '角色';
    }

    public function operationLogTargetId(): ?string
    {
        return $this->id === null ? null : (string) $this->id->getValue();
    }

    public function operationLogTargetName(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public function operationLogValues(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'sort' => $this->sort,
            'status' => $this->status->getValue(),
            'permission_ids' => $this->permissionIds,
        ];
    }

    private function assertNotBlank(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new \InvalidArgumentException($field.'不能为空');
        }
    }
}
