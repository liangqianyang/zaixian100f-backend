<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use Modules\System\Interfaces\Controllers\BaseController;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Domain\Exceptions\ErrorCodeInterface;
use Shared\Domain\Exceptions\WarningException;
use Tests\TestCase;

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
        ErrorCodeInterface $code = SystemErrorCode::OPERATION_FAILED,
        ?string $message = null,
        mixed $data = null,
        int $httpStatus = 400
    ): JsonResponse {
        return $this->error($code, $message, $data, $httpStatus);
    }

    public function testInvalidArgumentError(InvalidArgumentException $exception): JsonResponse
    {
        return $this->invalidArgumentError($exception);
    }

    public function testFail(ErrorCodeInterface $code, ?string $message = null, mixed $data = null): never
    {
        $this->fail($code, $message, $data);
    }

    public function testPaginate(array $data, int $total, int $page = 1, int $perPage = 15): JsonResponse
    {
        return $this->paginate($data, $total, $page, $perPage);
    }
}

class BaseControllerTest extends TestCase
{
    private TestController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new TestController;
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
     * 测试：错误响应 - 使用全局错误码枚举
     */
    public function test_error_with_global_error_code(): void
    {
        $response = $this->controller->testError(SystemErrorCode::PARAM_INVALID, '操作失败', null, 500);

        $this->assertEquals(500, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(SystemErrorCode::PARAM_INVALID->getCode(), $content['code']);
        $this->assertEquals('操作失败', $content['message']);
    }

    /**
     * 测试：错误响应 - 使用错误码枚举默认消息
     */
    public function test_error_with_error_code_enum(): void
    {
        $response = $this->controller->testError(SystemErrorCode::PARAM_INVALID);

        $this->assertEquals(400, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(SystemErrorCode::PARAM_INVALID->getCode(), $content['code']);
        $this->assertEquals(SystemErrorCode::PARAM_INVALID->getMessage(), $content['message']);
    }

    /**
     * 测试：错误响应 - 使用错误码枚举并覆盖消息
     */
    public function test_error_with_error_code_enum_and_custom_message(): void
    {
        $response = $this->controller->testError(SystemErrorCode::PARAM_INVALID, '覆盖的消息');

        $content = json_decode($response->getContent(), true);
        $this->assertEquals(SystemErrorCode::PARAM_INVALID->getCode(), $content['code']);
        $this->assertEquals('覆盖的消息', $content['message']);
    }

    /**
     * 测试：错误响应 - 默认值
     */
    public function test_error_with_defaults(): void
    {
        $response = $this->controller->testError();

        $content = json_decode($response->getContent(), true);
        $this->assertEquals(SystemErrorCode::OPERATION_FAILED->getCode(), $content['code']);
        $this->assertEquals(SystemErrorCode::OPERATION_FAILED->getMessage(), $content['message']);
    }

    /**
     * 测试：错误响应 - 带附加数据
     */
    public function test_error_with_additional_data(): void
    {
        $data = ['field' => 'name', 'error' => 'required'];
        $response = $this->controller->testError(SystemErrorCode::PARAM_INVALID, '验证失败', $data);

        $content = json_decode($response->getContent(), true);
        $this->assertEquals($data, $content['data']);
    }

    public function test_invalid_argument_error_uses_structured_error_code(): void
    {
        $response = $this->controller->testInvalidArgumentError(new InvalidArgumentException('菜单编码已存在'));

        $content = json_decode($response->getContent(), true);
        $this->assertEquals(SystemErrorCode::DATA_ALREADY_EXISTS->getCode(), $content['code']);
        $this->assertEquals('菜单编码已存在', $content['message']);
    }

    /**
     * 测试：抛出业务异常 - 使用全局错误码枚举
     */
    public function test_fail_with_global_error_code(): void
    {
        try {
            $this->controller->testFail(SystemErrorCode::PARAM_INVALID, '业务异常');
        } catch (WarningException $e) {
            $this->assertEquals(SystemErrorCode::PARAM_INVALID->getCode(), $e->getBusinessCode());
            $this->assertEquals('业务异常', $e->getMessage());
            $this->assertEquals('warning', $e->getLogLevel());

            return;
        }

        $this->fail('Expected WarningException was not thrown.');
    }

    /**
     * 测试：抛出业务异常 - 使用错误码枚举默认消息
     */
    public function test_fail_with_error_code_enum(): void
    {
        try {
            $this->controller->testFail(SystemErrorCode::PARAM_INVALID);
        } catch (WarningException $e) {
            $this->assertEquals(SystemErrorCode::PARAM_INVALID->getCode(), $e->getBusinessCode());
            $this->assertEquals(SystemErrorCode::PARAM_INVALID->getMessage(), $e->getMessage());
            $this->assertEquals('warning', $e->getLogLevel());

            return;
        }

        $this->fail('Expected WarningException was not thrown.');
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
