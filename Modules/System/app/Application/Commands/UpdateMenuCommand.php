<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

readonly class UpdateMenuCommand
{
    public function __construct(
        public ?string $code = null,
        public bool $hasCode = false,
        public ?string $name = null,
        public bool $hasName = false,
        public ?int $parentId = null,
        public bool $hasParentId = false,
        public ?int $type = null,
        public bool $hasType = false,
        public ?string $routeName = null,
        public bool $hasRouteName = false,
        public ?string $path = null,
        public bool $hasPath = false,
        public ?string $component = null,
        public bool $hasComponent = false,
        public ?string $redirect = null,
        public bool $hasRedirect = false,
        public ?string $icon = null,
        public bool $hasIcon = false,
        public ?string $rightIcon = null,
        public bool $hasRightIcon = false,
        public ?string $enterTransition = null,
        public bool $hasEnterTransition = false,
        public ?string $leaveTransition = null,
        public bool $hasLeaveTransition = false,
        public ?string $activeMenu = null,
        public bool $hasActiveMenu = false,
        public ?bool $isShow = null,
        public bool $hasIsShow = false,
        public ?bool $showParent = null,
        public bool $hasShowParent = false,
        public ?bool $isCache = null,
        public bool $hasIsCache = false,
        public ?bool $isTab = null,
        public bool $hasIsTab = false,
        public ?bool $isAffix = null,
        public bool $hasIsAffix = false,
        public ?string $iframeUrl = null,
        public bool $hasIframeUrl = false,
        public ?bool $iframeLoading = null,
        public bool $hasIframeLoading = false,
        public ?int $sort = null,
        public bool $hasSort = false,
        public ?int $status = null,
        public bool $hasStatus = false
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: self::nullableString($data, 'code'),
            hasCode: array_key_exists('code', $data),
            name: self::nullableString($data, 'name'),
            hasName: array_key_exists('name', $data),
            parentId: self::nullableInt($data, 'parent_id'),
            hasParentId: array_key_exists('parent_id', $data),
            type: self::nullableInt($data, 'type'),
            hasType: array_key_exists('type', $data),
            routeName: self::nullableString($data, 'route_name'),
            hasRouteName: array_key_exists('route_name', $data),
            path: self::nullableString($data, 'path'),
            hasPath: array_key_exists('path', $data),
            component: self::nullableString($data, 'component'),
            hasComponent: array_key_exists('component', $data),
            redirect: self::nullableString($data, 'redirect'),
            hasRedirect: array_key_exists('redirect', $data),
            icon: self::nullableString($data, 'icon'),
            hasIcon: array_key_exists('icon', $data),
            rightIcon: self::nullableString($data, 'right_icon'),
            hasRightIcon: array_key_exists('right_icon', $data),
            enterTransition: self::nullableString($data, 'enter_transition'),
            hasEnterTransition: array_key_exists('enter_transition', $data),
            leaveTransition: self::nullableString($data, 'leave_transition'),
            hasLeaveTransition: array_key_exists('leave_transition', $data),
            activeMenu: self::nullableString($data, 'active_menu'),
            hasActiveMenu: array_key_exists('active_menu', $data),
            isShow: self::nullableBool($data, 'is_show'),
            hasIsShow: array_key_exists('is_show', $data),
            showParent: self::nullableBool($data, 'show_parent'),
            hasShowParent: array_key_exists('show_parent', $data),
            isCache: self::nullableBool($data, 'is_cache'),
            hasIsCache: array_key_exists('is_cache', $data),
            isTab: self::nullableBool($data, 'is_tab'),
            hasIsTab: array_key_exists('is_tab', $data),
            isAffix: self::nullableBool($data, 'is_affix'),
            hasIsAffix: array_key_exists('is_affix', $data),
            iframeUrl: self::nullableString($data, 'iframe_url'),
            hasIframeUrl: array_key_exists('iframe_url', $data),
            iframeLoading: self::nullableBool($data, 'iframe_loading'),
            hasIframeLoading: array_key_exists('iframe_loading', $data),
            sort: self::nullableInt($data, 'sort'),
            hasSort: array_key_exists('sort', $data),
            status: self::nullableInt($data, 'status'),
            hasStatus: array_key_exists('status', $data)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function nullableString(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data)) {
            return null;
        }

        return $data[$key] === null ? '' : (string) $data[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function nullableInt(array $data, string $key): ?int
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return (int) $data[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function nullableBool(array $data, string $key): ?bool
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return (bool) filter_var($data[$key], FILTER_VALIDATE_BOOL);
    }
}
