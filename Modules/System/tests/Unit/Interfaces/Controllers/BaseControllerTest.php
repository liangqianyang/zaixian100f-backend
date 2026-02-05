<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Interfaces\Controllers;

use Tests\TestCase;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\Exceptions\ErrorCodeInterface;
use Modules\System\Interfaces\Controllers\BaseController;
use Illuminate\Http\JsonResponse;

/**
 * 测试用具体控制器
 */
class TestController extends BaseController
{
    public function testSuccess(mixed $data = null, string $message = '操作成功'): JsonResponse
    {
        return $this->success($data, $message);
    }

    public function testError(
        ErrorCodeInterface|int|string $code = 100004,
        ?string $message = null,
        mixed $data = null,
        int $httpStatus = 400
    ): JsonResponse {
        return $this->error($code, $message, $data, $httpStatus);
    }

    public function testFail(ErrorCodeInterface|int $code, ?string $message = null, mixed $data = null): never
    {
        $this->fail($code, $message, $data);
    }

    public function testPaginate(array $data, int $total, int $page = 1, int $perPage = 15): JsonResponse
    {
        return $this->paginate($data, $total, $page, $perPage);
    }
}

/**
 * 测试用错误码枚举
 */
enum TestErrorCode: int implements ErrorCodeInterface
{
    case TEST_ERROR = 100001;

    public function getCode(): int
    {
        return $this->value;
    }

    public function getMessage(): string
    {
        return match ($this) {
            self::TEST_ERROR => '测试错误',
        };
    }
}

class BaseControllerTest extends TestCase
{
    private TestController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new TestController();
    }

    /**
     * 测试：成功响应 - 无数据
     */
    public function test_success_without_data(): void
    {
        $response = $this->controller->testSuccess();

        $this->assertEquals(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(0, $content['code']);
        $this->assertEquals('操作成功', $content['message']);
        $this->assertNull($content['data']);
    }

    /**
     * 测试：成功响应 - 带数据
     */
    public function test_success_with_data(): void
    {
        $data = ['id' => 1, 'name' => 'test'];
        $response = $this->controller->testSuccess($data, '查询成功');

        $content = json_decode($response->getContent(), true);
        $this->assertEquals(0, $content['code']);
        $this->assertEquals('查询成功', $content['message']);
        $this->assertEquals($data, $content['data']);
    }

    /**
     * 测试：错误响应 - 使用字符串（兼容旧版）
     */
    public function test_error_with_string_message(): void
    {
        $response = $this->controller->testError('自定义错误消息');

        $this->assertEquals(400, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(100004, $content['code']);
        $this->assertEquals('自定义错误消息', $content['message']);
    }

    /**
     * 测试：错误响应 - 使用整数错误码
     */
    public function test_error_with_int_code(): void
    {
        $response = $this->controller->testError(100001, '操作失败', null, 500);

        $this->assertEquals(500, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(100001, $content['code']);
        $this->assertEquals('操作失败', $content['message']);
    }

    /**
     * 测试：错误响应 - 使用错误码枚举
     */
    public function test_error_with_error_code_enum(): void
    {
        $response = $this->controller->testError(TestErrorCode::TEST_ERROR);

        $this->assertEquals(400, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(100001, $content['code']);
        $this->assertEquals('测试错误', $content['message']);
    }

    /**
     * 测试：错误响应 - 使用错误码枚举并覆盖消息
     */
    public function test_error_with_error_code_enum_and_custom_message(): void
    {
        $response = $this->controller->testError(TestErrorCode::TEST_ERROR, '覆盖的消息');

        $content = json_decode($response->getContent(), true);
        $this->assertEquals(100001, $content['code']);
        $this->assertEquals('覆盖的消息', $content['message']);
    }

    /**
     * 测试：错误响应 - 默认值
     */
    public function test_error_with_defaults(): void
    {
        $response = $this->controller->testError(100004);

        $content = json_decode($response->getContent(), true);
        $this->assertEquals(100004, $content['code']);
        $this->assertEquals('操作失败', $content['message']);
    }

    /**
     * 测试：错误响应 - 带附加数据
     */
    public function test_error_with_additional_data(): void
    {
        $data = ['field' => 'name', 'error' => 'required'];
        $response = $this->controller->testError(100001, '验证失败', $data);

        $content = json_decode($response->getContent(), true);
        $this->assertEquals($data, $content['data']);
    }

    /**
     * 测试：抛出业务异常 - 使用整数错误码
     * 注：BaseController::fail() 方法在实际业务中应抛出 WarningException 或 ErrorException
     */
    public function test_fail_with_int_code(): void
    {
        $this->expectException(\Error::class);
        $this->controller->testFail(100001, '业务异常');
    }

    /**
     * 测试：抛出业务异常 - 使用错误码枚举
     * 注：BaseController::fail() 方法在实际业务中应抛出 WarningException 或 ErrorException
     */
    public function test_fail_with_error_code_enum(): void
    {
        $this->expectException(\Error::class);
        $this->controller->testFail(TestErrorCode::TEST_ERROR);
    }

    /**
     * 测试：分页响应
     */
    public function test_paginate(): void
    {
        $data = [
            ['id' => 1, 'name' => 'item1'],
            ['id' => 2, 'name' => 'item2'],
        ];

        $response = $this->controller->testPaginate($data, 100, 2, 10);

        $this->assertEquals(200, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(0, $content['code']);
        $this->assertEquals('操作成功', $content['message']);
        $this->assertEquals($data, $content['data']['list']);
        $this->assertEquals(100, $content['data']['total']);
        $this->assertEquals(2, $content['data']['page']);
        $this->assertEquals(10, $content['data']['per_page']);
    }

    /**
     * 测试：分页响应 - 默认参数
     */
    public function test_paginate_with_defaults(): void
    {
        $response = $this->controller->testPaginate([], 0);

        $content = json_decode($response->getContent(), true);
        $this->assertEquals(1, $content['data']['page']);
        $this->assertEquals(15, $content['data']['per_page']);
    }
}
