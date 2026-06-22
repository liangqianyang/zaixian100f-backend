<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\Entities\Concerns\AssertsNotBlank;
use Modules\System\Domain\Entities\Concerns\HasIdentity;
use Modules\System\Domain\Entities\Concerns\HasStatusToggle;
use Modules\System\Domain\Entities\Concerns\SystemOperationLogSubject;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;
use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 菜单实体。
 * 支持树形结构（children 在构建菜单树时动态挂载），分普通菜单与 iframe 菜单两类。
 */
class Menu implements OperationLogSubjectInterface
{
    use AssertsNotBlank;
    use HasIdentity;
    use HasStatusToggle;
    use SystemOperationLogSubject;

    protected const string ENTITY_LABEL = '菜单';

    /** 普通菜单类型。 */
    public const int TYPE_MENU = 1;

    /** iframe 菜单类型（内嵌外部页面）。 */
    public const int TYPE_IFRAME = 2;

    private ?DomainIdInterface $id = null;

    private MenuId $parentId;

    private string $code;

    private string $name;

    private int $type;

    private string $routeName;

    private string $path;

    private string $component;

    private string $redirect;

    private string $icon;

    private string $rightIcon;

    private string $enterTransition;

    private string $leaveTransition;

    private string $activeMenu;

    private bool $isShow;

    private bool $showParent;

    private bool $isCache;

    private bool $isTab;

    private bool $isAffix;

    private string $iframeUrl;

    private bool $iframeLoading;

    private int $sort;

    private Status $status;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    /** @var Menu[] */
    private array $children = [];

    /** 创建菜单；parentId/status 未传时使用默认（根级/启用）。 */
    public function __construct(
        string $code,
        string $name,
        ?MenuId $parentId = null,
        int $type = self::TYPE_MENU,
        string $routeName = '',
        string $path = '',
        string $component = '',
        string $redirect = '',
        string $icon = '',
        string $rightIcon = '',
        string $enterTransition = '',
        string $leaveTransition = '',
        string $activeMenu = '',
        bool $isShow = true,
        bool $showParent = true,
        bool $isCache = false,
        bool $isTab = true,
        bool $isAffix = false,
        string $iframeUrl = '',
        bool $iframeLoading = true,
        int $sort = 99,
        ?Status $status = null
    ) {
        self::assertNotBlank($code, '菜单编码');
        self::assertNotBlank($name, '菜单名称');

        $this->code = $code;
        $this->name = $name;
        $this->parentId = $parentId ?? new MenuId(0);
        $this->type = $type;
        $this->routeName = $routeName;
        $this->path = $path;
        $this->component = $component;
        $this->redirect = $redirect;
        $this->icon = $icon;
        $this->rightIcon = $rightIcon;
        $this->enterTransition = $enterTransition;
        $this->leaveTransition = $leaveTransition;
        $this->activeMenu = $activeMenu;
        $this->isShow = $isShow;
        $this->showParent = $showParent;
        $this->isCache = $isCache;
        $this->isTab = $isTab;
        $this->isAffix = $isAffix;
        $this->iframeUrl = $iframeUrl;
        $this->iframeLoading = $iframeLoading;
        $this->sort = $sort;
        $this->status = $status ?? Status::enabled();
    }

    /** 获取菜单 ID。 */
    public function getId(): ?MenuId
    {
        return $this->id;
    }

    /** 获取父级菜单 ID。 */
    public function getParentId(): MenuId
    {
        return $this->parentId;
    }

    /** 设置父级菜单 ID。 */
    public function setParentId(MenuId $parentId): void
    {
        $this->parentId = $parentId;
    }

    /** 获取菜单编码。 */
    public function getCode(): string
    {
        return $this->code;
    }

    /** 设置菜单编码（非空校验）。 */
    public function setCode(string $code): void
    {
        self::assertNotBlank($code, '菜单编码');

        $this->code = $code;
    }

    /** 获取菜单名称。 */
    public function getName(): string
    {
        return $this->name;
    }

    /** 设置菜单名称（非空校验）。 */
    public function setName(string $name): void
    {
        self::assertNotBlank($name, '菜单名称');

        $this->name = $name;
    }

    /** 获取路由路径。 */
    public function getPath(): string
    {
        return $this->path;
    }

    /** 设置路由路径。 */
    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    /** 获取前端组件路径。 */
    public function getComponent(): string
    {
        return $this->component;
    }

    /** 设置前端组件路径。 */
    public function setComponent(string $component): void
    {
        $this->component = $component;
    }

    /** 获取菜单图标。 */
    public function getIcon(): string
    {
        return $this->icon;
    }

    /** 设置菜单图标。 */
    public function setIcon(string $icon): void
    {
        $this->icon = $icon;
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

    /** 获取菜单类型。 */
    public function getType(): int
    {
        return $this->type;
    }

    /** 设置菜单类型。 */
    public function setType(int $type): void
    {
        $this->type = $type;
    }

    /** 是否为普通菜单类型。 */
    public function isMenu(): bool
    {
        return $this->type === self::TYPE_MENU;
    }

    /** 是否为 iframe 菜单类型。 */
    public function isIframe(): bool
    {
        return $this->type === self::TYPE_IFRAME;
    }

    /** 获取路由名称。 */
    public function getRouteName(): string
    {
        return $this->routeName;
    }

    /** 设置路由名称。 */
    public function setRouteName(string $routeName): void
    {
        $this->routeName = $routeName;
    }

    /** 获取重定向地址。 */
    public function getRedirect(): string
    {
        return $this->redirect;
    }

    /** 设置重定向地址。 */
    public function setRedirect(string $redirect): void
    {
        $this->redirect = $redirect;
    }

    /** 获取右侧图标。 */
    public function getRightIcon(): string
    {
        return $this->rightIcon;
    }

    /** 设置右侧图标。 */
    public function setRightIcon(string $rightIcon): void
    {
        $this->rightIcon = $rightIcon;
    }

    /** 获取入场过渡动画。 */
    public function getEnterTransition(): string
    {
        return $this->enterTransition;
    }

    /** 设置入场过渡动画。 */
    public function setEnterTransition(string $enterTransition): void
    {
        $this->enterTransition = $enterTransition;
    }

    /** 获取离场过渡动画。 */
    public function getLeaveTransition(): string
    {
        return $this->leaveTransition;
    }

    /** 设置离场过渡动画。 */
    public function setLeaveTransition(string $leaveTransition): void
    {
        $this->leaveTransition = $leaveTransition;
    }

    /** 获取高亮菜单编码。 */
    public function getActiveMenu(): string
    {
        return $this->activeMenu;
    }

    /** 设置高亮菜单编码。 */
    public function setActiveMenu(string $activeMenu): void
    {
        $this->activeMenu = $activeMenu;
    }

    /** 是否在菜单中显示。 */
    public function getIsShow(): bool
    {
        return $this->isShow;
    }

    /** 设置是否在菜单中显示。 */
    public function setIsShow(bool $isShow): void
    {
        $this->isShow = $isShow;
    }

    /** 是否显示父级。 */
    public function getShowParent(): bool
    {
        return $this->showParent;
    }

    /** 设置是否显示父级。 */
    public function setShowParent(bool $showParent): void
    {
        $this->showParent = $showParent;
    }

    /** 是否缓存页面。 */
    public function getIsCache(): bool
    {
        return $this->isCache;
    }

    /** 设置是否缓存页面。 */
    public function setIsCache(bool $isCache): void
    {
        $this->isCache = $isCache;
    }

    /** 是否作为标签页打开。 */
    public function getIsTab(): bool
    {
        return $this->isTab;
    }

    /** 设置是否作为标签页打开。 */
    public function setIsTab(bool $isTab): void
    {
        $this->isTab = $isTab;
    }

    /** 是否固定（不可关闭）。 */
    public function getIsAffix(): bool
    {
        return $this->isAffix;
    }

    /** 设置是否固定。 */
    public function setIsAffix(bool $isAffix): void
    {
        $this->isAffix = $isAffix;
    }

    /** 获取 iframe 地址。 */
    public function getIframeUrl(): string
    {
        return $this->iframeUrl;
    }

    /** 设置 iframe 地址。 */
    public function setIframeUrl(string $iframeUrl): void
    {
        $this->iframeUrl = $iframeUrl;
    }

    /** iframe 是否显示加载态。 */
    public function getIframeLoading(): bool
    {
        return $this->iframeLoading;
    }

    /** 设置 iframe 是否显示加载态。 */
    public function setIframeLoading(bool $iframeLoading): void
    {
        $this->iframeLoading = $iframeLoading;
    }

    /** 获取状态值对象。 */
    public function getStatus(): Status
    {
        return $this->status;
    }

    /** 是否为根级菜单（无父级）。 */
    public function isRoot(): bool
    {
        return $this->parentId->isRoot();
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
     * 获取子菜单列表（构建菜单树时挂载）。
     *
     * @return Menu[]
     */
    public function getChildren(): array
    {
        return $this->children;
    }

    /**
     * 设置子菜单列表。
     *
     * @param  Menu[]  $children
     */
    public function setChildren(array $children): void
    {
        $this->children = $children;
    }

    /** 追加单个子菜单。 */
    public function addChild(Menu $child): void
    {
        $this->children[] = $child;
    }

    /** 操作日志业务类型标识。 */
    public function operationLogBusinessType(): string
    {
        return 'menu';
    }

    /** 操作日志目标类型标识。 */
    public function operationLogTargetType(): string
    {
        return 'menu';
    }

    /** 操作日志目标中文标签。 */
    public function operationLogTargetLabel(): string
    {
        return '菜单';
    }

    /** 操作日志目标名称（取菜单名称）。 */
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
            'parent_id' => $this->parentId->getValue(),
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'route_name' => $this->routeName,
            'path' => $this->path,
            'component' => $this->component,
            'redirect' => $this->redirect,
            'icon' => $this->icon,
            'sort' => $this->sort,
            'status' => $this->status->getValue(),
        ];
    }
}
