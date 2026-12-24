# MageOS_TurnstileGraphQl

Lets a headless storefront render Cloudflare Turnstile for any form that has `mageos_turnstile` selected, through the existing `recaptchaFormConfig` query. Requires `MageOS_Turnstile`, which validates the token.

## Install

Neither this package nor `mage-os/module-turnstile` has a release or is on Packagist yet, so add both GitHub repositories first:

```bash
composer config repositories.turnstile vcs https://github.com/mage-os-lab/module-turnstile
composer config repositories.turnstile-graph-ql vcs https://github.com/mage-os-lab/module-turnstile-graph-ql
composer require mage-os/module-turnstile:dev-main mage-os/module-turnstile-graph-ql:dev-main
bin/magento module:enable MageOS_TurnstileGraphQl
bin/magento setup:upgrade
```

## Query

```graphql
{
  recaptchaFormConfig(formType: CUSTOMER_LOGIN) {
    is_enabled
    configurations {
      re_captcha_type   # MAGEOS_TURNSTILE
      website_key       # Turnstile site key
      theme             # auto | light | dark
      language_code     # Turnstile language code or auto
      size              # normal | flexible | compact
      appearance        # always | execute | interaction-only
      action            # pass to turnstile.render(); e.g. customer_login
      minimum_score     # always null for Turnstile
      validation_failure_message
      technical_failure_message
    }
  }
}
```

The module extends the core schema instead of adding its own query: `etc/schema.graphqls` adds `MAGEOS_TURNSTILE` to `ReCaptchaTypeEmum` (spelling is Magento's) and the nullable fields `size`, `appearance` and `action` to `ReCaptchaConfiguration`. Magento merges both into the core types; introspection lists the new enum value next to `INVISIBLE`, `RECAPTCHA` and `RECAPTCHA_V3`. For Google types the new fields are null. `recaptchaV3Config` is unchanged and never lists Turnstile.

## Calling a protected mutation

1. Render the widget with `sitekey = website_key`, `action = action`, and the theme, size, appearance and language from the query.
2. Send the token in the `X-ReCaptcha` header of the mutation (for example `generateCustomerToken`).
3. A token is valid for one successful validation only. Two protected mutations need two tokens, also when they are in one request. After a failure, reset the widget and get a new token.

The server rejects a token whose action differs from the form's `action`. A failed check returns Magento's generic `ReCaptcha validation failed, please try again`.

## Changes to the core query

- `recaptchaFormConfig` is redeclared with `@cache(cacheable: false)`. Without it, a GET request that combines it with a cacheable query (for example `cmsPage` or `products`) is stored in the page cache under the other query's tags, and a changed site key or form setting is served stale. The other side is that such a combined GET request is never cached, so request `recaptchaFormConfig` separately from cacheable queries.
- `RESEND_CONFIRMATION_EMAIL` is in the core `ReCaptchaFormEnum` but missing from the resolver's `formTypes` mapping, so the query failed for every captcha type. This module adds the mapping to `resend_confirmation_email`.
- The coupon form had no enum value. This module adds `COUPON_CODE`, mapped to `coupon_code`.
- The Payflow Pro form had no enum value either, although core protects `createPayflowProToken`. This module adds `PAYPAL_PAYFLOWPRO`, mapped to `paypal_payflowpro`.

All three mappings are added to the core resolver's `formTypes` argument, so they apply to Google types too.

## Non-API dependencies

| Dependency | Where | Reason |
|---|---|---|
| `Magento\ReCaptchaWebapiGraphQl\Model\Adapter\ReCaptchaConfigInterface` | `Model/Adapter/TurnstileConfig.php` | The only contract the `recaptchaFormConfig` resolver accepts for a provider; Google's types implement it the same way. |
| `Magento\ReCaptchaWebapiGraphQl\Model\Resolver\ReCaptchaFormConfig`, argument `providers` | `etc/graphql/di.xml` | The provider pool of `recaptchaFormConfig`, keyed by the captcha type code. |
| Plugin `afterResolve` on `ReCaptchaFormConfig` | `Plugin/AddTurnstileFieldsToFormConfig.php` | The resolver builds a fixed list of fields and does not pass the form to the provider; the plugin is the only place that sees both the form and the result. |
| `MageOS\Turnstile\Model\Frontend\UiConfigProvider` | `etc/graphql/di.xml` | Storefront Turnstile settings from the core package. |
| Schema types `ReCaptchaTypeEmum`, `ReCaptchaConfiguration`, `ReCaptchaFormEnum` | `etc/schema.graphqls` | GraphQL types carry no `@api`; the enum value must equal the upper-cased type code because the resolver upper-cases it. |
| `formTypes` argument of `ReCaptchaFormConfig` | `etc/graphql/di.xml` | Extended with three forms, and copied into the plugin. The resolver keeps the merged mapping in a private property; reading it at runtime would need reflection or the ObjectManager's raw argument config, whose format differs between compiled and non-compiled mode. `Test/Unit/Wiring/FormTypesContractTest.php` fails when the copy differs from the core mapping merged with this module's additions, or when an enum value has no mapping. |

`UiConfigResolverInterface` and `UiConfigProviderInterface` are `@api`.

CI installs the package into currently supported Mage-OS versions and checks DI compilation, PHPUnit, the Magento2 coding standard and Composer advisories. Until the core dependency `mage-os/module-turnstile: ^1.0` is released, CI installs its `main` branch as 1.0.0. The package declares no Composer repositories; CI gets the Mage-OS repository for platform dependencies through Graycore’s `magento_repository` input.
