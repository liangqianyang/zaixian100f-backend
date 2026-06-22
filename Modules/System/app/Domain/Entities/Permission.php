<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\Entities\Concerns\AssertsNotBlank;
use Modules\System\Domain\Entities\Concerns\HasIdentity;
use Modules\System\Domain\Entities\Concerns\HasStatusToggle;
use Modules\System\Domain\Entities\Concerns\SystemOperationLogSubject;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\PermissionId;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;
use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 权限实体。
 * 分为按钮权限与 API 权限两类，API 权限以 path + method 作为运行时路径鉴权依据。
 */
class Permission implements OperationLogSubjectInterface
{
    use AssertsNotBlank;
    use HasIdentity;
    use HasStatusToggle;
    use SystemOperationLogSubject;

    protected const string ENTITY_LABEL = '权限';

    /** 按钮类型权限：前端按钮级控制。 */
    public const int TYPE_BUTTON = 1;

    /** API 类型权限：后端路由路径鉴权。 */
    public const int TYPE_API = 2;

    private ?DomainIdInterface $id = null;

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

    /** 创建权限；menuId/status 未传时使用默认（0/启用）。 */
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
        self::assertNotBlank($name, '权限名称');
        self::assertNotBlank($code, '权限编码');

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

    /** 获取权限 ID。 */
    public function getId(): ?PermissionId
    {
        return $this->id;
    }

    /** 获取所属菜单 ID。 */
    public function getMenuId(): MenuId
    {
        return $this->menuId;
    }

    /** 设置所属菜单 ID。 */
    public function setMenuId(MenuId $menuId): void
    {
        $this->menuId = $menuId;
    }

    /** 获取权限名称。 */
    public function getName(): string
    {
        return $this->name;
    }

    /** 设置权限名称（非空校验）。 */
    public function setName(string $name): void
    {
        self::assertNotBlank($name, '权限名称');

        $this->name = $name;
    }

    /** 获取权限编码。 */
    public function getCode(): string
    {
        return $this->code;
    }

    /** 设置权限编码（非空校验）。 */
    public function setCode(string $code): void
    {
        self::assertNotBlank($code, '权限编码');

        $this->code = $code;
    }

    /** 获取描述。 */
    public function getDescription(): string
    {
        return $this->description;
    }

    /** 设置描述。 */
    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    /** 获取权限类型（按钮/API）。 */
    public function getType(): int
    {
        return $this->type;
    }

    /** 设置权限类型。 */
    public function setType(int $type): void
    {
        $this->type = $type;
    }

    /** 是否为按钮类型权限。 */
    public function isButtonType(): bool
    {
        return $this->type === self::TYPE_BUTTON;
    }

    /** 是否为 API 类型权限。 */
    public function isApiType(): bool
    {
        return $this->type === self::TYPE_API;
    }

    /** 获取 API 路径（API 权限的鉴权路径）。 */
    public function getPath(): string
    {
        return $this->path;
    }

    /** 设置 API 路径。 */
    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    /** 获取 HTTP 方法。 */
    public function getMethod(): string
    {
        return $this->method;
    }

    /** 设置 HTTP 方法。 */
    public function setMethod(string $method): void
    {
        $this->method = $method;
    }

    /** 获取排序值。 */
    public function getSort(): int
    {
        return $this->sort;
    }

    /** 设置排序值。 */
    public function setSort(int $sort): void
    {
        $this->sort = $sort;
    }

    /** 获取状态值对象。 */
    public function getStatus(): Status
    {
        return $this->status;
    }

    /** 获取创建时间。 */
    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** 设置创建时间（持久化后回填）。 */
    public function setCreatedAt(DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    /** 获取更新时间。 */
    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** 设置更新时间。 */
    public function setUpdatedAt(DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    /** 操作日志业务类型标识。 */
    public function operationLogBusinessType(): string
    {
        return 'permission';
    }

    /** 操作日志目标类型标识。 */
    public function operationLogTargetType(): string
    {
        return 'permission';
    }

    /** 操作日志目标中文标签。 */
    public function operationLogTargetLabel(): string
    {
        return '权限';
    }

    /** 操作日志目标名称（取权限名称）。 */
    public function operationLogTargetName(): string
    {
        return $this->name;
    }

    /**
     * 操作日志记录的字段快照值。
     *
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
}
