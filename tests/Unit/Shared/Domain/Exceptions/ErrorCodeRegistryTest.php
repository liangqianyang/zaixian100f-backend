<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Domain\Exceptions;

use Shared\Domain\Exceptions\ErrorCode\AuthErrorCode;
use Shared\Domain\Exceptions\ErrorCode\ErrorCodeModule;
use Shared\Domain\Exceptions\ErrorCode\ErrorCodeRegistry;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Tests\TestCase;

class ErrorCodeRegistryTest extends TestCase
{
    public function test_error_code_registry_is_consistent(): void
    {
        ErrorCodeRegistry::assertConsistent();

        $this->assertNotEmpty(ErrorCodeRegistry::all());
    }

    public function test_error_code_module_ranges_are_stable(): void
    {
        $this->assertTrue(ErrorCodeModule::SYSTEM->contains(SystemErrorCode::PARAM_INVALID->getCode()));
        $this->assertTrue(ErrorCodeModule::AUTH->contains(AuthErrorCode::TOKEN_INVALID->getCode()));
    }

    public function test_http_status_can_be_resolved_from_error_code(): void
    {
        $this->assertEquals(401, ErrorCodeRegistry::httpStatusFor(AuthErrorCode::TOKEN_INVALID));
        $this->assertEquals(403, ErrorCodeRegistry::httpStatusFor(AuthErrorCode::PERMISSION_DENIED));
        $this->assertEquals(404, ErrorCodeRegistry::httpStatusFor(SystemErrorCode::DATA_NOT_FOUND));
        $this->assertEquals(500, ErrorCodeRegistry::httpStatusFor(SystemErrorCode::DB_QUERY_ERROR));
    }
}
