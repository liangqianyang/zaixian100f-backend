<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\PermissionId;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;

/**
 * 权限实体
 */
class Permission implements OperationLogSubjectInterface
{
    public const int TYPE_BUTTON = 1;

    public const int TYPE_API = 2;

    private ?PermissionId $id = null;

    private MenuId $menuId;

    private string $name;

    private string $code;

    private string $description;

    private int $type;

    private string $path;

    private string $method;

    private int $sort;

    private Status $status;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(
        string $name,
        string $code,
        ?MenuId $menuId = null,
        string $description = '',
        int $type = self::TYPE_API,
        string $path = '',
        string $method = '',
        int $sort = 0,
        ?Status $status = null
    ) {
        $this->assertNotBlank($name, '权限名称');
        $this->assertNotBlank($code, '权限编码');

        $this->name = $name;
        $this->code = $code;
        $this->menuId = $menuId ?? new MenuId(0);
        $this->description = $description;
        $this->type = $type;
        $this->path = $path;
        $this->method = $method;
        $this->sort = $sort;
        $this->status = $status ?? Status::enabled();
    }

    public function getId(): ?PermissionId
    {
        return $this->id;
    }

    public function setId(PermissionId $id): void
    {
        if ($this->id !== null) {
            throw new \LogicException('权限ID不能重复设置');
        }

        $this->id = $id;
    }

    public function getMenuId(): MenuId
    {
        return $this->menuId;
    }

    public function setMenuId(MenuId $menuId): void
    {
        $this->menuId = $menuId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->assertNotBlank($name, '权限名称');

        $this->name = $name;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): void
    {
        $this->assertNotBlank($code, '权限编码');

        $this->code = $code;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getType(): int
    {
        return $this->type;
    }

    public function setType(int $type): void
    {
        $this->type = $type;
    }

    public function isButtonType(): bool
    {
        return $this->type === self::TYPE_BUTTON;
    }

    public function isApiType(): bool
    {
        return $this->type === self::TYPE_API;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function setMethod(string $method): void
    {
        $this->method = $method;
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

    public function operationLogBusinessDomain(): BusinessDomain
    {
        return BusinessDomain::SYSTEM;
    }

    public function operationLogBusinessType(): string
    {
        return 'permission';
    }

    public function operationLogTargetType(): string
    {
        return 'permission';
    }

    public function operationLogTargetLabel(): string
    {
        return '权限';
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
            'menu_id' => $this->menuId->getValue(),
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'type' => $this->type,
            'path' => $this->path,
            'method' => $this->method,
            'sort' => $this->sort,
            'status' => $this->status->getValue(),
        ];
    }

    private function assertNotBlank(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new \InvalidArgumentException($field.'不能为空');
        }
    }
}
