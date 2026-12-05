<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Test\Unit\Plugin;

use Magento\Framework\Exception\InputException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\ReCaptchaUi\Model\UiConfigResolverInterface;
use MageOS\TurnstileGraphQl\Plugin\AddTurnstileFieldsToFormConfig;
use PHPUnit\Framework\TestCase;

class AddTurnstileFieldsToFormConfigTest extends TestCase
{
    private const FORM_TYPES = ['CUSTOMER_LOGIN' => 'customer_login', 'PLACE_ORDER' => 'place_order'];

    public function testTurnstileResultGetsRenderingValuesOfTheRequestedForm(): void
    {
        $resolver = $this->createMock(UiConfigResolverInterface::class);
        $resolver->expects($this->once())->method('get')->with('place_order')->willReturn([
            'rendering' => ['size' => 'compact', 'appearance' => 'execute', 'action' => 'place_order'],
        ]);
        $plugin = new AddTurnstileFieldsToFormConfig($resolver, self::FORM_TYPES);

        $result = $this->callPlugin($plugin, $this->turnstileResult(), 'PLACE_ORDER');

        $this->assertSame('compact', $result['configurations']['size']);
        $this->assertSame('execute', $result['configurations']['appearance']);
        $this->assertSame('place_order', $result['configurations']['action']);
        $this->assertSame('1x00000000000000000000AA', $result['configurations']['website_key']);
    }

    public function testGoogleResultIsUntouched(): void
    {
        $resolver = $this->createMock(UiConfigResolverInterface::class);
        $resolver->expects($this->never())->method('get');
        $plugin = new AddTurnstileFieldsToFormConfig($resolver, self::FORM_TYPES);
        $google = ['is_enabled' => true, 'configurations' => ['re_captcha_type' => 'RECAPTCHA']];

        $this->assertSame($google, $this->callPlugin($plugin, $google, 'CUSTOMER_LOGIN'));
    }

    public function testDisabledFormIsUntouched(): void
    {
        $plugin = new AddTurnstileFieldsToFormConfig(
            $this->createStub(UiConfigResolverInterface::class),
            self::FORM_TYPES
        );
        $disabled = ['is_enabled' => false, 'configurations' => null];

        $this->assertSame($disabled, $this->callPlugin($plugin, $disabled, 'CUSTOMER_LOGIN'));
    }

    public function testUnmappedFormTypeFails(): void
    {
        $plugin = new AddTurnstileFieldsToFormConfig(
            $this->createStub(UiConfigResolverInterface::class),
            self::FORM_TYPES
        );

        $this->expectException(GraphQlInputException::class);
        $this->callPlugin($plugin, $this->turnstileResult(), 'RESEND_CONFIRMATION_EMAIL');
    }

    public function testUiConfigErrorBecomesGraphQlInputError(): void
    {
        $resolver = $this->createStub(UiConfigResolverInterface::class);
        $resolver->method('get')->willThrowException(new InputException(__('not configured')));
        $plugin = new AddTurnstileFieldsToFormConfig($resolver, self::FORM_TYPES);

        $this->expectException(GraphQlInputException::class);
        $this->callPlugin($plugin, $this->turnstileResult(), 'CUSTOMER_LOGIN');
    }

    /**
     * @return array
     */
    private function turnstileResult(): array
    {
        return [
            'is_enabled' => true,
            'configurations' => [
                're_captcha_type' => 'MAGEOS_TURNSTILE',
                'website_key' => '1x00000000000000000000AA',
            ],
        ];
    }

    /**
     * @param AddTurnstileFieldsToFormConfig $plugin
     * @param array $result
     * @param string $formType
     * @return mixed
     */
    private function callPlugin(AddTurnstileFieldsToFormConfig $plugin, array $result, string $formType): mixed
    {
        return $plugin->afterResolve(
            $this->createStub(ResolverInterface::class),
            $result,
            $this->createStub(Field::class),
            null,
            $this->createStub(ResolveInfo::class),
            null,
            ['formType' => $formType]
        );
    }
}
