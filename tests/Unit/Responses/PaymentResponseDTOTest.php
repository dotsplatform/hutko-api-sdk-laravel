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

    public function testToArrayExpectsOnlyPaymentMethodFromAdditionalInfo(): void
    {
        $dto = PaymentResponseDTO::fromArray([
            'additional_info' => '{"card_number":"4444555566661111","ip":"127.0.0.1","payment_method":"apple"}',
        ]);

        $data = $dto->toArray();

        $this->assertSame('apple', $data['payment_method']);
        $this->assertArrayNotHasKey('additional_info', $data);
        $this->assertStringNotContainsString('4444555566661111', json_encode($data));
        $this->assertSame(PaymentMethod::APPLE_PAY, PaymentResponseDTO::fromArray($data)->getPaymentMethodEnum());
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
