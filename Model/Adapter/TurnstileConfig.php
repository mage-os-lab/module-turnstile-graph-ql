<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Model\Adapter;

use Magento\ReCaptchaUi\Model\UiConfigProviderInterface;
use Magento\ReCaptchaWebapiGraphQl\Model\Adapter\ReCaptchaConfigInterface;

/**
 * Turnstile entry of the recaptchaFormConfig provider pool.
 */
class TurnstileConfig implements ReCaptchaConfigInterface
{
    /**
     * @param UiConfigProviderInterface $uiConfigProvider
     */
    public function __construct(
        private readonly UiConfigProviderInterface $uiConfigProvider
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getWebsiteKey(): string
    {
        return $this->getRenderingValue('sitekey');
    }

    /**
     * @inheritdoc
     */
    public function getTheme(): string
    {
        return $this->getRenderingValue('theme');
    }

    /**
     * @inheritdoc
     */
    public function getLanguageCode(): string
    {
        return $this->getRenderingValue('language');
    }

    /**
     * Turnstile has no score.
     *
     * @return float|null
     */
    public function getMinimumScore(): ?float
    {
        return null;
    }

    /**
     * Turnstile has no badge.
     *
     * @return string
     */
    public function getBadgePosition(): string
    {
        return '';
    }

    /**
     * Read one value of the storefront UI config, which is computed per call for the current store.
     *
     * @param string $key
     * @return string
     */
    private function getRenderingValue(string $key): string
    {
        return (string)($this->uiConfigProvider->get()['rendering'][$key] ?? '');
    }
}
