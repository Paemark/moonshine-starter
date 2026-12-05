<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Validation\EmailValidationService;
use PHPUnit\Framework\TestCase;

class EmailValidationServiceTest extends TestCase
{
    private EmailValidationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EmailValidationService();
    }

    public function test_normalizes_email(): void
    {
        $this->assertSame('john@example.com', $this->service->normalize('  John@Example.COM '));
    }

    public function test_valid_syntax(): void
    {
        $this->assertTrue($this->service->hasValidSyntax('info@company.co.ke'));
        $this->assertFalse($this->service->hasValidSyntax('not-an-email'));
    }

    public function test_detects_disposable(): void
    {
        $this->assertTrue($this->service->isDisposable('x@mailinator.com'));
        $this->assertFalse($this->service->isDisposable('x@company.co.ke'));
    }

    public function test_detects_role_based(): void
    {
        $this->assertTrue($this->service->isRoleBased('sales@company.co.ke'));
        $this->assertFalse($this->service->isRoleBased('john@company.co.ke'));
    }
}