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

class Menu implements OperationLogSubjectInterface
{
    use AssertsNotBlank;
    use HasIdentity;
    use HasStatusToggle;
    use SystemOperationLogSubject;

    protected const string ENTITY_LABEL = '菜单';

    public const int TYPE_MENU = 1;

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

    public function getId(): ?MenuId
    {
        return $this->id;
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
        self::assertNotBlank($code, '菜单编码');

        $this->code = $code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        self::assertNotBlank($name, '菜单名称');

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

    public function isMenu(): bool
    {
        return $this->type === self::TYPE_MENU;
    }

    public function isIframe(): bool
    {
        return $this->type === self::TYPE_IFRAME;
    }

    public function getRouteName(): string
    {
        return $this->routeName;
    }

    public function setRouteName(string $routeName): void
    {
        $this->routeName = $routeName;
    }

    public function getRedirect(): string
    {
        return $this->redirect;
    }

    public function setRedirect(string $redirect): void
    {
        $this->redirect = $redirect;
    }

    public function getRightIcon(): string
    {
        return $this->rightIcon;
    }

    public function setRightIcon(string $rightIcon): void
    {
        $this->rightIcon = $rightIcon;
    }

    public function getEnterTransition(): string
    {
        return $this->enterTransition;
    }

    public function setEnterTransition(string $enterTransition): void
    {
        $this->enterTransition = $enterTransition;
    }

    public function getLeaveTransition(): string
    {
        return $this->leaveTransition;
    }

    public function setLeaveTransition(string $leaveTransition): void
    {
        $this->leaveTransition = $leaveTransition;
    }

    public function getActiveMenu(): string
    {
        return $this->activeMenu;
    }

    public function setActiveMenu(string $activeMenu): void
    {
        $this->activeMenu = $activeMenu;
    }

    public function getIsShow(): bool
    {
        return $this->isShow;
    }

    public function setIsShow(bool $isShow): void
    {
        $this->isShow = $isShow;
    }

    public function getShowParent(): bool
    {
        return $this->showParent;
    }

    public function setShowParent(bool $showParent): void
    {
        $this->showParent = $showParent;
    }

    public function getIsCache(): bool
    {
        return $this->isCache;
    }

    public function setIsCache(bool $isCache): void
    {
        $this->isCache = $isCache;
    }

    public function getIsTab(): bool
    {
        return $this->isTab;
    }

    public function setIsTab(bool $isTab): void
    {
        $this->isTab = $isTab;
    }

    public function getIsAffix(): bool
    {
        return $this->isAffix;
    }

    public function setIsAffix(bool $isAffix): void
    {
        $this->isAffix = $isAffix;
    }

    public function getIframeUrl(): string
    {
        return $this->iframeUrl;
    }

    public function setIframeUrl(string $iframeUrl): void
    {
        $this->iframeUrl = $iframeUrl;
    }

    public function getIframeLoading(): bool
    {
        return $this->iframeLoading;
    }

    public function setIframeLoading(bool $iframeLoading): void
    {
        $this->iframeLoading = $iframeLoading;
    }

    public function getStatus(): Status
    {
        return $this->status;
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
     * @param  Menu[]  $children
     */
    public function setChildren(array $children): void
    {
        $this->children = $children;
    }

    public function addChild(Menu $child): void
    {
        $this->children[] = $child;
    }

    public function operationLogBusinessType(): string
    {
        return 'menu';
    }

    public function operationLogTargetType(): string
    {
        return 'menu';
    }

    public function operationLogTargetLabel(): string
    {
        return '菜单';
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
