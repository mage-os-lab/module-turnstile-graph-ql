# MageOS_TurnstileGraphQl

Lets a headless storefront render Cloudflare Turnstile for any form that has `mageos_turnstile` selected, through the existing `recaptchaFormConfig` query. Requires `MageOS_Turnstile`, which validates the token.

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

## Known gaps in the core GraphQL module

- `RESEND_CONFIRMATION_EMAIL` is in `ReCaptchaFormEnum` but missing from the resolver's form mapping, so querying it fails for every captcha type.
- The coupon form has no `ReCaptchaFormEnum` value.

## Non-API dependencies

| Dependency | Where | Reason |
|---|---|---|
| `Magento\ReCaptchaWebapiGraphQl\Model\Adapter\ReCaptchaConfigInterface` | `Model/Adapter/TurnstileConfig.php` | The only contract the `recaptchaFormConfig` resolver accepts for a provider; Google's types implement it the same way. |
| `Magento\ReCaptchaWebapiGraphQl\Model\Resolver\ReCaptchaFormConfig`, argument `providers` | `etc/graphql/di.xml` | The provider pool of `recaptchaFormConfig`, keyed by the captcha type code. |
| Plugin `afterResolve` on `ReCaptchaFormConfig` | `Plugin/AddTurnstileFieldsToFormConfig.php` | The resolver builds a fixed list of fields and does not pass the form to the provider; the plugin is the only place that sees both the form and the result. |
| `MageOS\Turnstile\Model\Frontend\UiConfigProvider` | `etc/graphql/di.xml` | Storefront Turnstile settings from the core package. |
| Schema types `ReCaptchaTypeEmum`, `ReCaptchaConfiguration`, `ReCaptchaFormEnum` | `etc/schema.graphqls` | GraphQL types carry no `@api`; the enum value must equal the upper-cased type code because the resolver upper-cases it. |
| `formTypes` mapping (enum value to form key) | `etc/graphql/di.xml` | Copy of the core resolver's private mapping; keep in sync when Magento adds forms. |

`UiConfigResolverInterface` and `UiConfigProviderInterface` are `@api`.
