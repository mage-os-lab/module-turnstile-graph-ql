<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Test\Unit\Wiring;

use Magento\ReCaptchaWebapiGraphQl\Model\Resolver\ReCaptchaFormConfig;
use MageOS\TurnstileGraphQl\Plugin\AddTurnstileFieldsToFormConfig;
use MageOS\TurnstileGraphQl\Test\Unit\Support\ModuleFiles;
use PHPUnit\Framework\TestCase;

/**
 * The plugin keeps its own copy of the resolver's formTypes argument, which is private to a non-API class.
 */
class FormTypesContractTest extends TestCase
{
    use ModuleFiles;

    private const CORE_MODULE = 'Magento_ReCaptchaWebapiGraphQl';

    public function testPluginMappingEqualsTheMergedResolverMapping(): void
    {
        $merged = array_replace(
            $this->arrayArgument($this->graphQlDi(self::CORE_MODULE), ReCaptchaFormConfig::class, 'formTypes'),
            $this->arrayArgument($this->graphQlDi(), ReCaptchaFormConfig::class, 'formTypes')
        );
        $plugin = $this->arrayArgument($this->graphQlDi(), AddTurnstileFieldsToFormConfig::class, 'formTypes');

        ksort($merged);
        ksort($plugin);
        $this->assertSame($merged, $plugin);
    }

    public function testEveryFormEnumValueIsMapped(): void
    {
        $enumValues = array_values(array_unique(array_merge(
            $this->enumValues($this->schema(self::CORE_MODULE), 'ReCaptchaFormEnum'),
            $this->enumValues($this->schema(), 'ReCaptchaFormEnum')
        )));
        $plugin = $this->arrayArgument($this->graphQlDi(), AddTurnstileFieldsToFormConfig::class, 'formTypes');

        sort($enumValues);
        $mapped = array_keys($plugin);
        sort($mapped);
        $this->assertSame($enumValues, $mapped);
    }
}
