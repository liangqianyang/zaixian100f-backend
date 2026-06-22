<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\System\Domain\Entities\Menu;

/**
 * 菜单资源：将 Menu 实体转为接口输出数组，并支持递归构建树形结构。
 *
 * @property Menu $resource
 */
class MenuResource extends JsonResource
{
    /**
     * 转为输出数组（含全部菜单字段与时间戳格式化）。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId()?->getValue(),
            'code' => $this->resource->getCode(),
            'name' => $this->resource->getName(),
            'parent_id' => $this->resource->getParentId()->getValue(),
            'type' => $this->resource->getType(),
            'route_name' => $this->resource->getRouteName(),
            'path' => $this->resource->getPath(),
            'component' => $this->resource->getComponent(),
            'redirect' => $this->resource->getRedirect(),
            'icon' => $this->resource->getIcon(),
            'right_icon' => $this->resource->getRightIcon(),
            'enter_transition' => $this->resource->getEnterTransition(),
            'leave_transition' => $this->resource->getLeaveTransition(),
            'active_menu' => $this->resource->getActiveMenu(),
            'is_show' => $this->resource->getIsShow(),
            'show_parent' => $this->resource->getShowParent(),
            'is_cache' => $this->resource->getIsCache(),
            'is_tab' => $this->resource->getIsTab(),
            'is_affix' => $this->resource->getIsAffix(),
            'iframe_url' => $this->resource->getIframeUrl(),
            'iframe_loading' => $this->resource->getIframeLoading(),
            'sort' => $this->resource->getSort(),
            'status' => $this->resource->getStatus()->getValue(),
            'created_at' => $this->resource->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $this->resource->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 转换为树形结构数据
     *
     * @return array<string, mixed>
     */
    public function toTreeArray(Request $request): array
    {
        $data = $this->toArray($request);
        $data['children'] = self::collectionToTreeArray($this->resource->getChildren(), $request);

        return $data;
    }

    /**
     * 将菜单集合转换为树形数组
     *
     * @param  Menu[]  $menus
     * @return array<array<string, mixed>>
     */
    public static function collectionToTreeArray(array $menus, Request $request): array
    {
        $result = [];
        foreach ($menus as $menu) {
            $resource = new self($menu);
            $result[] = $resource->toTreeArray($request);
        }

        return $result;
    }
}
