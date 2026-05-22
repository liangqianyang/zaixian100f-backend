<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\ValueObjects\MenuId;
use PHPUnit\Framework\TestCase;

class MenuTest extends TestCase
{
    /**
     * 测试：创建菜单成功
     */
    public function test_can_create_menu(): void
    {
        $menu = new Menu('system', '系统管理');

        $this->assertEquals('system', $menu->getCode());
        $this->assertEquals('系统管理', $menu->getName());
        $this->assertTrue($menu->isEnabled());
        $this->assertTrue($menu->isRoot());
    }

    /**
     * 测试：创建带父菜单的子菜单
     */
    public function test_can_create_child_menu(): void
    {
        $parentId = new MenuId(1);
        $menu = new Menu('system_user', '用户管理', $parentId);

        $this->assertEquals(1, $menu->getParentId()->getValue());
        $this->assertFalse($menu->isRoot());
    }

    /**
     * 测试：设置和获取ID
     */
    public function test_can_set_and_get_id(): void
    {
        $menu = new Menu('system', '系统管理');
        $this->assertNull($menu->getId());

        $menu->setId(new MenuId(1));
        $this->assertEquals(1, $menu->getId()->getValue());
    }

    public function test_code_and_name_cannot_be_blank(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Menu(' ', '系统管理');
    }

    public function test_menu_id_can_only_be_set_once(): void
    {
        $menu = new Menu('system', '系统管理');
        $menu->setId(new MenuId(1));

        $this->expectException(\LogicException::class);

        $menu->setId(new MenuId(2));
    }

    /**
     * 测试：菜单类型为 TYPE_MENU
     */
    public function test_default_type_is_menu(): void
    {
        $menu = new Menu('system', '系统管理');

        $this->assertEquals(Menu::TYPE_MENU, $menu->getType());
        $this->assertTrue($menu->isMenu());
        $this->assertFalse($menu->isIframe());
    }

    /**
     * 测试：菜单类型为 TYPE_IFRAME
     */
    public function test_can_create_iframe_menu(): void
    {
        $menu = new Menu('docs', '文档', null, Menu::TYPE_IFRAME);

        $this->assertEquals(Menu::TYPE_IFRAME, $menu->getType());
        $this->assertTrue($menu->isIframe());
        $this->assertFalse($menu->isMenu());
    }

    /**
     * 测试：启用和禁用菜单
     */
    public function test_can_enable_and_disable_menu(): void
    {
        $menu = new Menu('system', '系统管理');
        $this->assertTrue($menu->isEnabled());

        $menu->disable();
        $this->assertFalse($menu->isEnabled());

        $menu->enable();
        $this->assertTrue($menu->isEnabled());
    }

    /**
     * 测试：设置路由相关属性
     */
    public function test_can_set_route_attributes(): void
    {
        $menu = new Menu('system', '系统管理');

        $menu->setRouteName('SystemIndex');
        $menu->setPath('/system');
        $menu->setComponent('system/index');
        $menu->setRedirect('/system/user');

        $this->assertEquals('SystemIndex', $menu->getRouteName());
        $this->assertEquals('/system', $menu->getPath());
        $this->assertEquals('system/index', $menu->getComponent());
        $this->assertEquals('/system/user', $menu->getRedirect());
    }

    /**
     * 测试：设置图标
     */
    public function test_can_set_icons(): void
    {
        $menu = new Menu('system', '系统管理');

        $menu->setIcon('setting');
        $menu->setRightIcon('arrow-right');

        $this->assertEquals('setting', $menu->getIcon());
        $this->assertEquals('arrow-right', $menu->getRightIcon());
    }

    /**
     * 测试：设置显示控制属性
     */
    public function test_can_set_display_controls(): void
    {
        $menu = new Menu('system', '系统管理');

        $menu->setIsShow(false);
        $menu->setShowParent(false);
        $menu->setIsCache(true);
        $menu->setIsTab(false);
        $menu->setIsAffix(true);

        $this->assertFalse($menu->getIsShow());
        $this->assertFalse($menu->getShowParent());
        $this->assertTrue($menu->getIsCache());
        $this->assertFalse($menu->getIsTab());
        $this->assertTrue($menu->getIsAffix());
    }

    /**
     * 测试：设置 iframe 相关属性
     */
    public function test_can_set_iframe_attributes(): void
    {
        $menu = new Menu('docs', '文档', null, Menu::TYPE_IFRAME);

        $menu->setIframeUrl('https://example.com');
        $menu->setIframeLoading(false);

        $this->assertEquals('https://example.com', $menu->getIframeUrl());
        $this->assertFalse($menu->getIframeLoading());
    }

    /**
     * 测试：设置排序
     */
    public function test_can_set_sort(): void
    {
        $menu = new Menu('system', '系统管理');
        $this->assertEquals(99, $menu->getSort());

        $menu->setSort(1);
        $this->assertEquals(1, $menu->getSort());
    }

    /**
     * 测试：设置时间戳
     */
    public function test_can_set_timestamps(): void
    {
        $menu = new Menu('system', '系统管理');
        $now = new DateTimeImmutable;

        $menu->setCreatedAt($now);
        $menu->setUpdatedAt($now);

        $this->assertEquals($now, $menu->getCreatedAt());
        $this->assertEquals($now, $menu->getUpdatedAt());
    }

    /**
     * 测试：添加子菜单
     */
    public function test_can_add_children(): void
    {
        $parent = new Menu('system', '系统管理');
        $child1 = new Menu('system_user', '用户管理');
        $child2 = new Menu('system_role', '角色管理');

        $parent->addChild($child1);
        $parent->addChild($child2);

        $this->assertCount(2, $parent->getChildren());
    }

    /**
     * 测试：设置子菜单列表
     */
    public function test_can_set_children(): void
    {
        $parent = new Menu('system', '系统管理');
        $children = [
            new Menu('system_user', '用户管理'),
            new Menu('system_role', '角色管理'),
        ];

        $parent->setChildren($children);

        $this->assertCount(2, $parent->getChildren());
    }

    /**
     * 测试：设置动画相关属性
     */
    public function test_can_set_transition_attributes(): void
    {
        $menu = new Menu('system', '系统管理');

        $menu->setEnterTransition('fade-in');
        $menu->setLeaveTransition('fade-out');
        $menu->setActiveMenu('system_user');

        $this->assertEquals('fade-in', $menu->getEnterTransition());
        $this->assertEquals('fade-out', $menu->getLeaveTransition());
        $this->assertEquals('system_user', $menu->getActiveMenu());
    }
}
