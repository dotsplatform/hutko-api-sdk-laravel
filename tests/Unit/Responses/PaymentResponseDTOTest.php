<?php

/**
 * Description of PaymentResponseDTOTest.php
 * @copyright Copyright (c) DOTSPLATFORM, LLC
 * @author    Eduard Danylov <eduard.danylov@dotsplatform.com>
 */

namespace Tests\Unit\Responses;

use Dots\Hutko\App\Client\Resources\Consts\PaymentMethod;
use Dots\Hutko\App\Client\Responses\PaymentResponseDTO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PaymentResponseDTOTest extends TestCase
{
    public function testFromArrayExpectsPaymentRequisites(): void
    {
        $dto = PaymentResponseDTO::fromArray([
            'approval_code' => '336115',
            'rrn' => '046554110559',
            'masked_card' => '535395XXXXXX0835',
            'card_type' => 'MasterCard',
        ]);

        $this->assertSame('336115', $dto->getApprovalCode());
        $this->assertSame('046554110559', $dto->getRrn());
        $this->assertSame('535395XXXXXX0835', $dto->getMaskedCard());
        $this->assertSame('MasterCard', $dto->getCardType());
    }

    public function testFromArrayExpectsLeadingZeroOfApprovalCodeIsKept(): void
    {
        $dto = PaymentResponseDTO::fromArray([
            'approval_code' => '027440',
        ]);

        $this->assertSame('027440', $dto->getApprovalCode());
    }

    public function testFromArrayExpectsNullRequisitesWhenTheyAreAbsent(): void
    {
        $dto = PaymentResponseDTO::fromArray([
            'order_id' => 'order-id',
        ]);

        $this->assertNull($dto->getApprovalCode());
        $this->assertNull($dto->getCardType());
        $this->assertNull($dto->getPaymentMethodEnum());
    }

    #[DataProvider('paymentMethodsProvider')]
    public function testGetPaymentMethodEnumExpectsMethodFromAdditionalInfo(
        string|array|null $additionalInfo,
        ?PaymentMethod $expectedPaymentMethod,
    ): void {
        $dto = PaymentResponseDTO::fromArray([
            'additional_info' => $additionalInfo,
        ]);

        $this->assertSame($expectedPaymentMethod, $dto->getPaymentMethodEnum());
    }

    #[DataProvider('captureStatusesProvider')]
    public function testIsCapturedExpectsCaptureStatusFromAdditionalInfo(
        string|array|null $additionalInfo,
        bool $expectedIsCaptured,
    ): void {
        $dto = PaymentResponseDTO::fromArray([
            'order_status' => 'approved',
            'additional_info' => $additionalInfo,
        ]);

        $this->assertSame($expectedIsCaptured, $dto->isCaptured());
        $this->assertTrue($dto->isApproved());
    }

    public function testGetCaptureStatusExpectsTopLevelValueIsKept(): void
    {
        $dto = PaymentResponseDTO::fromArray([
            'capture_status' => 'captured',
            'additional_info' => '{"capture_status":null}',
        ]);

        $this->assertSame('captured', $dto->getCaptureStatus());
    }

    #[DataProvider('captureAmountsProvider')]
    public function testGetCaptureAmountInCentsExpectsCaptureAmountFromAdditionalInfo(
        string|array|null $additionalInfo,
        ?int $expectedCaptureAmountInCents,
    ): void {
        $dto = PaymentResponseDTO::fromArray([
            'actual_amount' => '45919',
            'additional_info' => $additionalInfo,
        ]);

        $this->assertSame($expectedCaptureAmountInCents, $dto->getCaptureAmountInCents());
        $this->assertSame(45919, $dto->getActualAmount());
    }

    public function testToArrayExpectsOnlyPaymentMethodAndCaptureFieldsFromAdditionalInfo(): void
    {
        $dto = PaymentResponseDTO::fromArray([
            'additional_info' => '{"card_number":"4444555566661111","ip":"127.0.0.1","payment_method":"apple","capture_status":"captured","capture_amount":400.5}',
        ]);

        $data = $dto->toArray();

        $this->assertSame('apple', $data['payment_method']);
        $this->assertSame('captured', $data['capture_status']);
        $this->assertSame(400.5, $data['capture_amount']);
        $this->assertSame(40050, PaymentResponseDTO::fromArray($data)->getCaptureAmountInCents());
        $this->assertArrayNotHasKey('additional_info', $data);
        $this->assertStringNotContainsString('4444555566661111', json_encode($data));
        $this->assertSame(PaymentMethod::APPLE_PAY, PaymentResponseDTO::fromArray($data)->getPaymentMethodEnum());
        $this->assertTrue(PaymentResponseDTO::fromArray($data)->isCaptured());
    }

    public static function captureStatusesProvider(): array
    {
        return [
            'captured' => ['{"capture_status":"captured","capture_amount":1.0}', true],
            'decoded object' => [['capture_status' => 'captured'], true],
            'hold' => ['{"capture_status":"hold"}', false],
            'not captured yet' => ['{"capture_status":null,"capture_amount":null}', false],
            'no status' => ['{"bank_name":"Bank"}', false],
            'broken json' => ['{"capture_status":', false],
            'null' => [null, false],
        ];
    }

    public static function captureAmountsProvider(): array
    {
        return [
            'partial capture in currency units' => ['{"capture_status":"captured","capture_amount":400}', 40000],
            'fractional amount' => ['{"capture_status":"captured","capture_amount":400.19}', 40019],
            'numeric string' => ['{"capture_status":"captured","capture_amount":"459.19"}', 45919],
            'decoded object' => [['capture_status' => 'captured', 'capture_amount' => 12.5], 1250],
            'hold' => ['{"capture_status":"hold","capture_amount":0}', 0],
            'not captured yet' => ['{"capture_status":null,"capture_amount":null}', null],
            'not a number' => ['{"capture_amount":"abc"}', null],
            'no amount' => ['{"bank_name":"Bank"}', null],
            'broken json' => ['{"capture_amount":', null],
            'null' => [null, null],
        ];
    }

    public static function paymentMethodsProvider(): array
    {
        return [
            'apple' => ['{"payment_method":"apple"}', PaymentMethod::APPLE_PAY],
            'google' => ['{"payment_method":"googlepay"}', PaymentMethod::GOOGLE_PAY],
            'card' => ['{"payment_method":"card"}', PaymentMethod::CARD],
            'decoded object' => [['payment_method' => 'apple'], PaymentMethod::APPLE_PAY],
            'unknown method' => ['{"payment_method":"other"}', null],
            'method is not a string' => ['{"payment_method":null}', null],
            'no method' => ['{"bank_name":"Bank"}', null],
            'broken json' => ['{"payment_method":', null],
            'empty string' => ['', null],
            'null' => [null, null],
        ];
    }
}
