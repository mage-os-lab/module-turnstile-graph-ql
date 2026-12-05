<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Test\Unit\Wiring;

use Magento\ReCaptchaWebapiGraphQl\Model\Resolver\ReCaptchaFormConfig;
use MageOS\TurnstileGraphQl\Model\Adapter\TurnstileConfig;
use MageOS\TurnstileGraphQl\Plugin\AddTurnstileFieldsToFormConfig;
use MageOS\TurnstileGraphQl\Test\Unit\Support\ModuleFiles;
use PHPUnit\Framework\TestCase;

class RegistrationTest extends TestCase
{
    use ModuleFiles;

    public function testProviderIsInTheFormConfigPoolUnderTheTypeCode(): void
    {
        $xpath = $this->graphQlDi();
        $providers = $this->arrayArgument($xpath, ReCaptchaFormConfig::class, 'providers');
        $this->assertArrayHasKey('mageos_turnstile', $providers);

        $virtualType = $xpath->query(
            sprintf('/config/virtualType[@name="%s"]', $providers['mageos_turnstile'])
        )->item(0);
        $this->assertNotNull($virtualType, 'Provider virtual type is not declared');
        $this->assertSame(TurnstileConfig::class, $virtualType->getAttribute('type'));
        $this->assertSame(
            'MageOS\Turnstile\Model\Frontend\UiConfigProvider',
            trim(
                $xpath->query('arguments/argument[@name="uiConfigProvider"]', $virtualType)->item(0)?->textContent
                ?? ''
            )
        );
    }

    public function testFieldsPluginIsDeclaredOnTheFormConfigResolver(): void
    {
        $plugins = $this->graphQlDi()->query(
            sprintf(
                '/config/type[@name="%s"]/plugin[@type="%s"]',
                ReCaptchaFormConfig::class,
                AddTurnstileFieldsToFormConfig::class
            )
        );

        $this->assertSame(1, $plugins->length);
        $this->assertNotSame('true', $plugins->item(0)->getAttribute('disabled'));
    }

    public function testTypeEnumHasTheUpperCasedTypeCode(): void
    {
        $this->assertContains('MAGEOS_TURNSTILE', $this->enumValues($this->schema(), 'ReCaptchaTypeEmum'));
    }

    public function testConfigurationTypeHasTheTurnstileFields(): void
    {
        $fields = $this->fields($this->schema(), 'ReCaptchaConfiguration');

        foreach (['size', 'appearance', 'action'] as $name) {
            $this->assertArrayHasKey($name, $fields);
            $this->assertSame(
                'String',
                $fields[$name]->type->name->value ?? null,
                $name . ' must be a nullable String'
            );
        }
    }
}
