# Red Pharma POS forecasting deployment handover

The changes are prepared for the legacy Laravel POS at [pos.redpharmabd.com](https://pos.redpharmabd.com/report/product_order_quantity_alert). Nothing has been deployed to production. Perform the release after store closing, once the supervisor confirms the operators have finished active sales. The release does not require application-wide maintenance mode.

## Continue from another device

Use `main` in [trtayebee089/redpharma-pos](https://github.com/trtayebee089/redpharma-pos). Its baseline is `175eefc0f082d981a044152ad6601091d6f4454a` on `main`.

```bash
git clone --branch main https://github.com/trtayebee089/redpharma-pos.git
cd redpharma-pos
git log -1 --oneline
git diff --name-status 175eefc HEAD
```

The original Windows source was `D:\01 REDPHARMA\00 CODEBASE\backend - ocr pos`. The report includes supplier and date filters, on-demand forecasting and fallback, and the selected-supplier quantity calculation. The optional **Forecast days** field accepts a whole number from 1 to 366. Leave it blank to use the selected date range with both dates included. For example, 1–14 December gives a 14-day forecast by default, or a 30-day forecast if the client enters 30. The selected date range still controls the historical data. Sales history stops at today when the selected end date is in the future. **Generate from sales** pre-fills quantities from selected-period sales minus stock and rounds to whole boxes using the product pack sizes. The forecast column separately shows predicted demand and a suggested order quantity. **Save Draft Order** explicitly writes to the existing draft table. The change preserves the legacy server's draft-insert behavior and adds a JSON response for the forecast report. All-company draft generation, the scheduled command, and the optional sales-table index are outside this release.

## Production file list

| Path | Change |
| --- | --- |
| `app/Services/OpenAI/StockForecastService.php` | Batch forecasts, validate output, cache results and fall back to recent sales estimates. |
| `app/Http/Controllers/ReportController.php` | Add the forecast handler, aggregate order report sales, expose pack sizes, and provide JSON draft-save responses when requested by the report. |
| `routes/web.php` | Add the forecast POST inside the existing authenticated report group. |
| `config/services.php` | Add the forecast API key and model configuration if absent. Preserve the deployed OpenAI settings for other features. |
| `resources/views/backend/report/order_qty_alert_report.blade.php` | Display forecast status and quantities, request batches sequentially, and handle report actions. |

The tests and this handover belong in GitHub. Use the table above to identify server changes.

## Preflight

1. Verify the live POS account, application root, document root, PHP CLI version and deployment mechanism. The public report redirected to staff sign-in during the read-only check. The deployed report template, controller, routes and database schema have yet to be compared through authenticated access.
2. Capture the current deployed versions and checksums of the five target files. Record whether the new service is already installed. Keep the originals and checksums in a private directory outside the web root. Use the server copies as the base if they differ from GitHub. In shared files, merge only the relevant changes and review the resulting diff. Check for existing forecast routes and OpenAI configuration before adding entries.
3. Use a staging copy of the current live application with an isolated database and test account. Check that `products.stripe_qty`, `products.piece_qty`, the existing `product_order_quantitys` table and the sale unit fields used by the report are present. Inspect the live sales-history indexes using read-only metadata and check query plans and timings on staging for a typical and a large supplier. Treat any required schema work as a separate release.
4. Confirm the hosting configuration can reach OpenAI if the AI result is needed. Reuse the server's `OPENAI_API_KEY` and the existing `OPENAI_FORECAST_MODEL` if configured. The integration sends product codes, names, categories, stock and aggregate sales history and requests `store: false`. Verify the business approves this data flow before enabling the integration. The PHP service uses a recent-sales estimate when the key or provider is unavailable. Keep configuration values and staff credentials outside GitHub and shared logs.
5. Check the staging report after changing supplier and date and paginating. Confirm that Generate Forecast is the only action that starts analysis, and test the default and a custom forecast duration, then save a partial draft during analysis. Verify a fallback response, a supplier with no eligible products, and a user without report permission. Check box, strip and piece quantities against a known product. Save a small test draft on staging and confirm the saved rows and draft-list navigation. Open the sales counter and verify search, cart and checkout on staging.

## Off-hours release

1. Confirm no sale is in progress and record a baseline from the live report, login page and sales counter using an authorized staff session. Record current response times and recent application errors so regressions are distinguishable.
2. Build a patch against the actual server versions using the file list above. Check the PHP syntax of shared code with the server's PHP version. Prepare the replacements outside the live paths, then use the host's normal release mechanism. If deploying files individually, install the service and merge configuration and controller changes first, register the route next, and publish the view last. Use atomic replacement where the host supports it.
3. Check whether Laravel's route and configuration caches are active. Make the matching cache artifacts visible with the release using the existing host procedure. Confirm the forecast route resolves and Blade picks up the new view. Avoid site-wide service restarts, cache flushes, dependency installs and database migrations during this report release.
4. Verify the live report for one small supplier with an existing report-authorized staff account. Confirm forecast results or fallback, quantity calculation and how long the report takes. Keep this production check read-only with respect to drafts and sales. Verify the sales counter still opens and its product search responds. Check application and PHP logs before calling the release complete.

## Rollback

Restore the saved production view, route, controller, service and configuration in reverse order, or switch back to the previous release if the host uses versioned releases. Restore the corresponding route and configuration cache artifacts when applicable. If the service was new, remove it after the route and controller have been restored. Confirm the previous report and sales counter load and record the rollback time. This code release has no database migration to reverse. Any draft explicitly saved by a user is business data and needs separate review.

## Local verification

Install the locked dependencies in the isolated checkout. Run the tests with the checked-in PHPUnit configuration, which uses in-memory SQLite and array session and cache stores. Do not point the checkout at the store database for these tests.

```bash
composer install --no-scripts --no-interaction
php vendor/bin/phpunit --do-not-cache-result tests/Unit/StockForecastServiceTest.php
php vendor/bin/phpunit --do-not-cache-result tests/Feature/OrderForecastDraftResponseTest.php
php artisan route:list --path=report/product_order_quantity_alert
```

The isolated branch passed five tests with 22 assertions. Laravel registered both report routes, and the Blade template compiled. The forecasting tests simulate the provider. A passing suite is evidence for the source branch and does not verify the production schema, hosting configuration or live checkout.
