<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Test\Unit\Model\Adapter;

use Magento\ReCaptchaUi\Model\UiConfigProviderInterface;
use MageOS\TurnstileGraphQl\Model\Adapter\TurnstileConfig;
use PHPUnit\Framework\TestCase;

class TurnstileConfigTest extends TestCase
{
    public function testValuesComeFromTurnstileRendering(): void
    {
        $config = $this->createConfig([
            'rendering' => [
                'sitekey' => '1x00000000000000000000AA',
                'theme' => 'dark',
                'language' => 'pl',
                'size' => 'compact',
                'provider' => 'mageos_turnstile',
            ],
        ]);

        $this->assertSame('1x00000000000000000000AA', $config->getWebsiteKey());
        $this->assertSame('dark', $config->getTheme());
        $this->assertSame('pl', $config->getLanguageCode());
    }

    public function testScoreIsNullAndBadgeIsEmpty(): void
    {
        $config = $this->createConfig(['rendering' => ['sitekey' => 'k']]);

        $this->assertNull($config->getMinimumScore());
        $this->assertSame('', $config->getBadgePosition());
    }

    public function testMissingValuesBecomeEmptyStrings(): void
    {
        $config = $this->createConfig([]);

        $this->assertSame('', $config->getWebsiteKey());
        $this->assertSame('', $config->getTheme());
        $this->assertSame('', $config->getLanguageCode());
    }

    /**
     * @param array $uiConfig
     * @return TurnstileConfig
     */
    private function createConfig(array $uiConfig): TurnstileConfig
    {
        $provider = $this->createStub(UiConfigProviderInterface::class);
        $provider->method('get')->willReturn($uiConfig);
        return new TurnstileConfig($provider);
    }
}
