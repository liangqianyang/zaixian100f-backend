<?php

declare(strict_types=1);

namespace Modules\System\Application\DTOs;

use Modules\System\Domain\Entities\Menu;

/** 当前用户信息聚合 DTO：用户档案 + 可访问菜单树 + 按钮权限编码列表。 */
readonly class CurrentUserResult
{
    /**
     * @param  Menu[]  $menus
     * @param  array<string>  $permissions
     */
    public function __construct(
        public AdminUserProfile $user,
        public array $menus,
        public array $permissions
    ) {}
}
