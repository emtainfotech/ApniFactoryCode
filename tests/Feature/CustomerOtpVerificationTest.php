<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerController;
use ReflectionMethod;
use Tests\TestCase;

class CustomerOtpVerificationTest extends TestCase
{
    public function test_normalize_otp_target_lowercases_email_and_keeps_mobile_10_digits(): void
    {
        $controller = app(CustomerController::class);
        $rm = new ReflectionMethod(CustomerController::class, 'normalizeOtpTarget');
        $rm->setAccessible(true);

        $this->assertSame('buyer.test@gmail.com', $rm->invoke($controller, '  Buyer.Test@GMAIL.com  '));
        $this->assertSame('9876543210', $rm->invoke($controller, '+91 98765-43210'));
    }

    public function test_sendotp_and_verifyotp_validate_missing_or_invalid_inputs_cleanly(): void
    {
        $badEmail = $this->postJson('/api/sendotp', [
            'emailmobile' => 'not-an-email',
            'sendon'      => 'email',
        ]);
        $badEmail->assertStatus(422);
        $badEmail->assertJsonPath('status', false);

        $emptyVerify = $this->postJson('/api/verifyotp', [
            'emailmobile' => '',
            'otp'         => '',
        ]);
        $emptyVerify->assertStatus(400);
        $emptyVerify->assertJsonPath('status', false);
    }
}
