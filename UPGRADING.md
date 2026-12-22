# Upgrading

## From v3 to v4

`scan()` now uses OpenAI [structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs), so the
response always has the types the `Receipt` DTO expects.

- **Published `receipt` prompt:** extra fields you added to it are no longer returned. Move the prompt to a template with
  another name, which keeps using JSON mode, or add your own schema to `schemas` in the config. If you did not change the prompt, publish it again
  with `--force` or delete your copy.
- **Models:** the model must support structured outputs when you use the `receipt` template.
- **Removed constants:** the GPT-3.5 and GPT-4 constants in `ModelNames` are gone, because OpenAI has shut the models down.
  Use `ModelNames::GPT6_LUNA`, or pass another model name as a string.
- **Removed completions support:** `ModelNames::isCompletionModel()` and the legacy completions API are gone.
- **Merchant:** `city`, `zip`, `country`, `website`, `email` and `phone` are now filled in when the receipt has them. They
  used to be `null`.
- **Subclasses of `ReceiptScanner`:** `scan()` and `raw()` take a new `$schema` argument, `sendRequest()` no longer takes
  `$isCompletion`, and `extractResponseText()` is gone.
