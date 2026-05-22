<?php

declare(strict_types=1);

namespace Modules\System\Application\DTOs;

use Modules\System\Domain\Entities\Menu;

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
