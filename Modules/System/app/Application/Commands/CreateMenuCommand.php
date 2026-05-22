<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\ValueObjects\Status;

readonly class CreateMenuCommand
{
    public function __construct(
        public string $code,
        public string $name,
        public int $parentId = 0,
        public int $type = Menu::TYPE_MENU,
        public string $routeName = '',
        public string $path = '',
        public string $component = '',
        public string $redirect = '',
        public string $icon = '',
        public string $rightIcon = '',
        public string $enterTransition = '',
        public string $leaveTransition = '',
        public string $activeMenu = '',
        public bool $isShow = true,
        public bool $showParent = true,
        public bool $isCache = false,
        public bool $isTab = true,
        public bool $isAffix = false,
        public string $iframeUrl = '',
        public bool $iframeLoading = true,
        public int $sort = 99,
        public int $status = Status::ENABLED
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: (string) $data['code'],
            name: (string) $data['name'],
            parentId: (int) ($data['parent_id'] ?? 0),
            type: (int) ($data['type'] ?? Menu::TYPE_MENU),
            routeName: (string) ($data['route_name'] ?? ''),
            path: (string) ($data['path'] ?? ''),
            component: (string) ($data['component'] ?? ''),
            redirect: (string) ($data['redirect'] ?? ''),
            icon: (string) ($data['icon'] ?? ''),
            rightIcon: (string) ($data['right_icon'] ?? ''),
            enterTransition: (string) ($data['enter_transition'] ?? ''),
            leaveTransition: (string) ($data['leave_transition'] ?? ''),
            activeMenu: (string) ($data['active_menu'] ?? ''),
            isShow: (bool) ($data['is_show'] ?? true),
            showParent: (bool) ($data['show_parent'] ?? true),
            isCache: (bool) ($data['is_cache'] ?? false),
            isTab: (bool) ($data['is_tab'] ?? true),
            isAffix: (bool) ($data['is_affix'] ?? false),
            iframeUrl: (string) ($data['iframe_url'] ?? ''),
            iframeLoading: (bool) ($data['iframe_loading'] ?? true),
            sort: (int) ($data['sort'] ?? 99),
            status: (int) ($data['status'] ?? Status::ENABLED)
        );
    }
}
