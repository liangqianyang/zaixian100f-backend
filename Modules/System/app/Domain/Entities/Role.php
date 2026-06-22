<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\Entities\Concerns\AssertsNotBlank;
use Modules\System\Domain\Entities\Concerns\HasIdentity;
use Modules\System\Domain\Entities\Concerns\HasStatusToggle;
use Modules\System\Domain\Entities\Concerns\SystemOperationLogSubject;
use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;
use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 角色实体。
 * 角色通过权限 id 列表承载与权限的关联，用于授权策略同步。
 */
class Role implements OperationLogSubjectInterface
{
    use AssertsNotBlank;
    use HasIdentity;
    use HasStatusToggle;
    use SystemOperationLogSubject;

    protected const string ENTITY_LABEL = '角色';

    private ?DomainIdInterface $id = null;

    private string $name;

    private string $description;

    private int $sort;

    private Status $status;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    /** @var array<int> */
    private array $permissionIds = [];

    /** 创建角色；status 未传时默认启用。 */
    public function __construct(
        string $name,
        string $description = '',
        int $sort = 0,
        ?Status $status = null
    ) {
        self::assertNotBlank($name, '角色名称');

        $this->name = $name;
        $this->description = $description;
        $this->sort = $sort;
        $this->status = $status ?? Status::enabled();
    }

    /** 获取角色 ID。 */
    public function getId(): ?RoleId
    {
        return $this->id;
    }

    /** 获取角色名称。 */
    public function getName(): string
    {
        return $this->name;
    }

    /** 设置角色名称（非空校验）。 */
    public function setName(string $name): void
    {
        self::assertNotBlank($name, '角色名称');

        $this->name = $name;
    }

    /** 获取角色描述。 */
    public function getDescription(): string
    {
        return $this->description;
    }

    /** 设置角色描述。 */
    public function setDescription(string $description): void
    {
        $this->description = $description;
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

    /**
     * 获取关联权限 id 列表。
     *
     * @return array<int>
     */
    public function getPermissionIds(): array
    {
        return $this->permissionIds;
    }

    /**
     * 设置关联权限 id 列表。
     *
     * @param  array<int>  $permissionIds
     */
    public function setPermissionIds(array $permissionIds): void
    {
        $this->permissionIds = $permissionIds;
    }

    /** 操作日志业务类型标识。 */
    public function operationLogBusinessType(): string
    {
        return 'role';
    }

    /** 操作日志目标类型标识。 */
    public function operationLogTargetType(): string
    {
        return 'role';
    }

    /** 操作日志目标中文标签。 */
    public function operationLogTargetLabel(): string
    {
        return '角色';
    }

    /** 操作日志目标名称（取角色名称）。 */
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
            'name' => $this->name,
            'description' => $this->description,
            'sort' => $this->sort,
            'status' => $this->status->getValue(),
            'permission_ids' => $this->permissionIds,
        ];
    }
}
