<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Test\Unit\Wiring;

use MageOS\TurnstileGraphQl\Test\Unit\Support\ModuleFiles;
use PHPUnit\Framework\TestCase;

class CacheabilityTest extends TestCase
{
    use ModuleFiles;

    public function testRecaptchaFormConfigIsNotCacheable(): void
    {
        $field = $this->fields($this->schema(), 'Query')['recaptchaFormConfig'] ?? null;
        $this->assertNotNull($field, 'Query.recaptchaFormConfig is not redeclared');

        $cacheable = null;
        foreach ($field->directives as $directive) {
            if ($directive->name->value !== 'cache') {
                continue;
            }
            foreach ($directive->arguments as $argument) {
                if ($argument->name->value === 'cacheable') {
                    $cacheable = $argument->value->value;
                }
            }
        }
        $this->assertFalse($cacheable, 'Query.recaptchaFormConfig needs @cache(cacheable: false)');
    }
}
