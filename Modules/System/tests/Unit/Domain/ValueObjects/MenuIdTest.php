<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\ValueObjects;

use Modules\System\Domain\ValueObjects\MenuId;
use PHPUnit\Framework\TestCase;

class MenuIdTest extends TestCase
{
    /**
     * 测试：有效菜单ID创建成功
     */
    public function test_can_create_valid_menu_id(): void
    {
        $menuId = new MenuId(1);

        $this->assertEquals(1, $menuId->getValue());
        $this->assertEquals('1', (string) $menuId);
    }

    /**
     * 测试：菜单ID为0表示根菜单
     */
    public function test_menu_id_zero_is_root(): void
    {
        $menuId = new MenuId(0);

        $this->assertEquals(0, $menuId->getValue());
        $this->assertTrue($menuId->isRoot());
    }

    /**
     * 测试：菜单ID为负数抛出异常
     */
    public function test_negative_menu_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('菜单ID不能为负数');

        new MenuId(-1);
    }

    /**
     * 测试：equals 方法比较两个相同菜单ID
     */
    public function test_equals_returns_true_for_same_menu_id(): void
    {
        $menuId1 = new MenuId(1);
        $menuId2 = new MenuId(1);

        $this->assertTrue($menuId1->equals($menuId2));
    }

    /**
     * 测试：equals 方法比较两个不同菜单ID
     */
    public function test_equals_returns_false_for_different_menu_id(): void
    {
        $menuId1 = new MenuId(1);
        $menuId2 = new MenuId(2);

        $this->assertFalse($menuId1->equals($menuId2));
    }

    /**
     * 测试：isRoot 方法对非0 ID返回false
     */
    public function test_is_root_returns_false_for_non_zero_id(): void
    {
        $menuId = new MenuId(1);

        $this->assertFalse($menuId->isRoot());
    }
}
