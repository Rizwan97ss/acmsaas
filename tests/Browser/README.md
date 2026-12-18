# Browser smoke tests

Each test language on a phone (375 px) and a desktop screen: the main pages must load without script errors, in the language's direction and font, no wider than the screen and with no text left in English. Every page's screenshot is attached to the report.

```bash
# Test languages for scripts that have no translation yet (fake, never commit them)
php artisan lang:check --write
TRANSLATION_DRIVER=fake php artisan lang:translate ar hi zh-Hans th de --budget=100000000
npm run build   # after the languages: the build bundles lang/*.json

# A running app with the demo data, e.g.
php artisan tenants:create demo "Demo School" --demo
php artisan serve

npx playwright install chromium
SMOKE_URL=http://demo.localhost:8000 npx playwright test
SMOKE_LOCALES=ar,th npx playwright test --project=phone   # a few only
npx playwright show-report test-results/browser-report      # screenshots
```

Remove the generated `lang/{ar,hi,zh-Hans,th,de}.json` afterwards (`git checkout lang/ && git clean -f lang/`), or they will be offered as real languages.
