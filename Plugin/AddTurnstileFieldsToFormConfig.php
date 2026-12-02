<?php

declare(strict_types=1);

namespace MageOS\TurnstileGraphQl\Plugin;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\ReCaptchaUi\Model\UiConfigResolverInterface;

/**
 * Fills size, appearance and action of a Turnstile form; the core resolver knows only Google fields.
 */
class AddTurnstileFieldsToFormConfig
{
    private const TYPE = 'MAGEOS_TURNSTILE';

    /**
     * @param UiConfigResolverInterface $uiConfigResolver
     * @param array $formTypes ReCaptchaFormEnum value => captcha form key
     */
    public function __construct(
        private readonly UiConfigResolverInterface $uiConfigResolver,
        private readonly array $formTypes = []
    ) {
    }

    /**
     * Add the per-form Turnstile rendering values to the recaptchaFormConfig result.
     *
     * @param ResolverInterface $subject
     * @param mixed $result
     * @param Field $field
     * @param mixed $context
     * @param ResolveInfo $info
     * @param array|null $value
     * @param array|null $args
     * @return mixed
     * @throws GraphQlInputException
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterResolve(
        ResolverInterface $subject,
        mixed $result,
        Field $field,
        mixed $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): mixed {
        if (!is_array($result) || ($result['configurations']['re_captcha_type'] ?? null) !== self::TYPE) {
            return $result;
        }
        $formKey = $this->formTypes[(string)($args['formType'] ?? '')] ?? null;
        if ($formKey === null) {
            throw new GraphQlInputException(__('Configuration for provided captcha type can not be retrieved.'));
        }
        try {
            $rendering = $this->uiConfigResolver->get($formKey)['rendering'] ?? [];
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(
                __('Configuration for provided captcha type can not be retrieved.'),
                $e
            );
        }
        $result['configurations']['size'] = $rendering['size'] ?? null;
        $result['configurations']['appearance'] = $rendering['appearance'] ?? null;
        $result['configurations']['action'] = $rendering['action'] ?? null;
        return $result;
    }
}
