<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Test\Unit\Wiring;

use Magento\ReCaptchaWebapiGraphQl\Model\Resolver\ReCaptchaFormConfig;
use MageOS\TurnstileGraphQl\Plugin\AddTurnstileFieldsToFormConfig;
use MageOS\TurnstileGraphQl\Test\Unit\Support\ModuleFiles;
use PHPUnit\Framework\TestCase;

class FormMappingTest extends TestCase
{
    use ModuleFiles;

    private const ADDED_FORMS = [
        'RESEND_CONFIRMATION_EMAIL' => 'resend_confirmation_email',
        'COUPON_CODE' => 'coupon_code',
        'PAYPAL_PAYFLOWPRO' => 'paypal_payflowpro',
    ];

    public function testCoreResolverGetsTheMissingFormKeys(): void
    {
        $mapping = $this->arrayArgument($this->graphQlDi(), ReCaptchaFormConfig::class, 'formTypes');

        foreach (self::ADDED_FORMS as $enumValue => $formKey) {
            $this->assertSame($formKey, $mapping[$enumValue] ?? null, $enumValue . ' is not mapped');
        }
    }

    public function testPluginKnowsTheAddedForms(): void
    {
        $mapping = $this->arrayArgument($this->graphQlDi(), AddTurnstileFieldsToFormConfig::class, 'formTypes');

        foreach (self::ADDED_FORMS as $enumValue => $formKey) {
            $this->assertSame($formKey, $mapping[$enumValue] ?? null, $enumValue . ' is not mapped');
        }
    }

    public function testCouponAndPayflowFormsAreAddedToTheEnum(): void
    {
        $values = $this->enumValues($this->schema(), 'ReCaptchaFormEnum');

        $this->assertContains('COUPON_CODE', $values);
        $this->assertContains('PAYPAL_PAYFLOWPRO', $values);
    }
}
