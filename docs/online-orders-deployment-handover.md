# Red Pharma POS Online Orders deployment handover

Deploy to the legacy POS at [pos.redpharmabd.com](https://pos.redpharmabd.com/) after the store closes and the shift lead confirms the last sale is complete. The source is [trtayebee089/redpharma-pos](https://github.com/trtayebee089/redpharma-pos), feature commit [`5b301df`](https://github.com/trtayebee089/redpharma-pos/commit/5b301df02362cdf8e54f6667376009579ef84627). Production deployment is pending. The local browser verification used a restored database and synthetic orders and payouts.

## Release scope

- Website orders appear in **Online Orders** and its reports. The counter **Sales List**, search, and Excel export exclude website orders.
- The order-details page uses the current live four-card layout. Delivery status and payment status display separately. Dispatch deducts stock once. Staff confirm COD when collection is verified.
- The dashboard adds **Online Order Sales** as the fifth card. It shows the number and value of orders currently marked Delivered with a delivery event in the selected date range, subject to warehouse and staff access.
- **Reports → Online Orders & Steadfast Payouts** shows order payments, COD, courier fees, adjustments, bank receipts and differences. A verified payout can credit a selected account once.

## Prepare from another device

In a clean checkout, fetch `main` and review the feature commit. Use that commit for the release file list even if the documentation on `main` is newer.

```bash
git clone --branch main https://github.com/trtayebee089/redpharma-pos.git
cd redpharma-pos
git log -1 --oneline
git show --stat 5b301df02362cdf8e54f6667376009579ef84627
git diff --name-status 505c754 5b301df
```

Use the `app/`, `database/`, `resources/` and `routes/` files in that diff as the deployment file list. Keep `tests/` and this handover in the repository. Compare shared files against the actual production copies before packaging, especially `routes/web.php`, the Sales and Online Orders controllers, the Sale model, and the dashboard and sidebar views. Merge the feature into the deployed versions if they differ. Preserve the installed forecast routes, dependencies, `.env`, and uploaded files.

The GitHub POS commit contains the dispatch, payment and reporting changes. The separate website checkout controller changed in the Windows checkout is absent from this repository. On a staging copy of the running storefront checkout and POS, verify that placing a website order establishes a reliable stock state and that dispatch reduces physical stock exactly once across the two applications. Check for a reservation timestamp, a pending dispatch marker, or a deduction timestamp that matches the actual stock movement. Stop the release if a new order has no reliable stock marker. For older orders with unclear stock history, require the operator to reconcile the product and warehouse quantities before choosing **Deduct stock now** or **Stock was already deducted**.

## Before closing the store

1. Confirm the production Laravel root, document root, PHP CLI version, database and normal release mechanism with the hosting account. Check that the PHP CLI and web workers use the intended runtime and database.
2. Prepare and verify a full database backup and a copy or snapshot of the current application release, including active route and view cache settings. Keep the backups and their checksums in private storage outside the web root. Verify the backup can restore to an isolated database. Record the release time and the location of both backups.
3. On staging with a current production schema copy, rehearse the targeted migration, activate the candidate release, and run the sales and online checks below. Confirm baseline versions of the files that have server-specific changes. Compare current POS, Sales List, dashboard and accounting behavior with the candidate.
4. Schedule the window with the shift lead. At the start of the window, confirm operators are clear of checkout and coordinate a pause for website dispatch, COD confirmation and payout entry until verification is complete. Use the existing hosting procedure to prevent requests from reaching a mix of old and new files during the switch. Also hold new website checkouts during the switch if the storefront shares the database.
5. Record baseline read-only checks for an ordinary POS sale, a website order, a product's stock at the test warehouse, and the affected payment/account records. Record the time range, references and authorized reviewer. Keep customer and bank details in the internal release record.

## Migrate, then activate

Stage the code and the migration in the release directory before switching traffic. The new code reads the new tables. Apply the schema change first and activate the matching code only after validation.

The migration conditionally adds `sales.stock_reserved_at`, `stock_released_at` and `stock_deducted_at` if missing. It adds nullable `sales.stock_dispatch_pending` and creates `online_order_cod_receipts`, `online_order_payouts` and `online_order_payout_lines`. Existing sales and payments receive no backfill.

From the reviewed Laravel release root on the intended production connection, set `MIGRATION` and check its status. If status says **Pending**, verify that `stock_dispatch_pending` and the three new tables are absent before running it. Existing reservation, release and deduction timestamps are expected on some installations. If any new objects already exist while the migration is Pending, stop and reconcile the schema and migration ledger with the database administrator. MySQL and MariaDB can retain DDL from an interrupted migration.

```bash
MIGRATION=database/migrations/2026_12_28_180000_add_online_order_audit_and_settlements.php

php artisan migrate:status --path="$MIGRATION"

# Run only after the initial status and schema check.
php artisan migrate --path="$MIGRATION" --force
php artisan migrate:status --path="$MIGRATION"
```

Record the migration batch. Confirm status is **Ran**, the three tables exist, and the new tables are empty on a first installation. The following read-only SQL checks the configured database when run in a session already connected to it.

```sql
SELECT DATABASE() AS database_name;
SELECT migration, batch
FROM migrations
WHERE migration = '2026_12_28_180000_add_online_order_audit_and_settlements';

SELECT COLUMN_NAME, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'sales'
  AND COLUMN_NAME IN (
    'stock_dispatch_pending', 'stock_reserved_at',
    'stock_released_at', 'stock_deducted_at'
  );

SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'online_order_cod_receipts',
    'online_order_payouts',
    'online_order_payout_lines'
  );
```

Switch to the complete reviewed release using the host's normal procedure. Refresh the matching route and Blade caches if the host uses them, and follow its normal PHP worker or OPcache release procedure if required. Check the registered routes and verify they respond from the production hostname with an authorized staff session.

```bash
php artisan route:list --path=online-sales
php artisan route:list --path=report/online-orders
php artisan route:list --path=sales/export-all
```

## Verify before reopening POS

| Check | Pass criteria |
| --- | --- |
| POS opens | A normal cashier can sign in, open `/pos`, select the usual warehouse or register, and search or scan a known SKU. The price, availability and cart quantity are correct. |
| Counter checkout on staging | Complete an ordinary cash sale through the POS. Confirm one sale and one payment record, one stock deduction, correct cash change and due, and a working receipt and reprint. If the store uses another payment method, repeat with its approved staging test method. |
| Counter records on production | A known existing counter sale still appears in the Sales List, search and Excel export, with its original paid amount, due and payment history. Its receipt opens. A production checkout write requires an authorized store test transaction and the store's normal reversal procedure. |
| Online separation on production | Open an existing website order through the single **Online Orders** sidebar link. Confirm the four detail cards, products, tracking history and invoice link. The website reference appears in the Online Orders search/export and is absent from the Sales List search/export. Run these checks using the same date and warehouse filters. |
| Online order flow on staging | Place a test website order and dispatch it to **In Transit**. Compare both product and warehouse quantities. Repeating the status update does not deduct twice. Mark Delivered without entering COD and confirm the order remains Unpaid or Partial according to its actual payments. Confirm COD and check Paid/Due and that no extra cash payment row was created. |
| Dashboard and access | The **Online Order Sales** card appears in the five-card row on desktop. Its count and value match delivered orders in the selected delivery-date and warehouse filters. Test a restricted staff account as well as an authorized report user. |
| Steadfast and accounting | The report and CSV exports load. On staging, import a sample payout, compare gross COD, fees, net, amount received and variance, and confirm a duplicate is rejected. Use **Report only** for a bank credit already posted. For a new payout credited to a designated account on staging, verify one credit on that account's statement and balance sheet and unchanged ordinary sale payments. |

On production, use existing orders, sales and reports for the smoke checks. Keep synthetic dispatches, COD entries and payout imports on staging. Review the Laravel and PHP logs for new errors on sales data, checkout, stock, invoices, reports and accounting. Reopen the POS after the shift lead signs off on ordinary checkout and the team has a clear decision on resuming online processing.

## Rollback

**App rollback is the first response** if cashiers cannot complete checkout, counter payment or stock results change, Online Orders double-deducts, or accounting duplicates a credit.

1. Hold affected work and record the failure, time, sale or payout references, and whether a transaction committed. Check the saved sale, payment and stock before retrying any failed checkout. Preserve the current database and logs for reconciliation.
2. Switch back to the previous application release or restore its saved files and matching route and view caches as one coordinated change. Keep the additive migration in place for normal rollback. Verify cashier login, POS cart, Sales List, payment history, stock and receipts. Reopen ordinary sales after the shift lead signs off.
3. Keep online status changes, COD confirmations and payout entry on hold until the affected orders and balances have been reconciled. The previous code may mark delivery as Paid automatically or omit the new payout credits from Accounting views. Review any dispatch, COD receipt, payout, account credit or stock change already recorded during the release. Leave those records available for reconciliation. A code rollback does not reverse those business events.
4. Consider schema rollback only if the database owner confirms that the three new tables are empty, the workflow has produced no new stock or status changes, the dispatch marker has no non-null values, and both applications have returned to versions that do not use the schema. Verify the captured batch contains only this migration, use the candidate's migration file while the previous app is active, and inspect the rollback preview before executing. If production took any writes, prefer reconciliation over restoring an older full database, which could discard later sales or payments.

Confirm the recorded batch and check for data before considering the schema rollback. Run this only after the previous release is active and online writes are held.

```sql
SELECT migration, batch
FROM migrations
WHERE batch = (
  SELECT batch FROM migrations
  WHERE migration = '2026_12_28_180000_add_online_order_audit_and_settlements'
);

SELECT
  (SELECT COUNT(*) FROM online_order_cod_receipts) AS cod_count,
  (SELECT COUNT(*) FROM online_order_payouts) AS payout_count,
  (SELECT COUNT(*) FROM online_order_payout_lines) AS payout_line_count,
  (SELECT COUNT(*) FROM sales WHERE stock_dispatch_pending IS NOT NULL) AS marked_sale_count;
```

Run the preview from the candidate release directory in Bash. Enter the verified batch number when prompted. Confirm that the preview contains only the expected removals.

```bash
MIGRATION=database/migrations/2026_12_28_180000_add_online_order_audit_and_settlements.php
read -r -p 'Verified migration batch number: ' BATCH
if [[ "$BATCH" =~ ^[1-9][0-9]*$ ]]; then
  php artisan migrate:rollback --batch="$BATCH" --path="$MIGRATION" --pretend --force
else
  printf '%s\n' 'Enter a valid batch number before continuing.'
fi
```

After database-owner approval, use the same shell session and batch to execute the schema rollback.

```bash
if [[ "$BATCH" =~ ^[1-9][0-9]*$ ]]; then
  php artisan migrate:rollback --batch="$BATCH" --path="$MIGRATION" --force &&
    php artisan migrate:status --path="$MIGRATION"
fi
```

The migration rollback drops the three new tables and `stock_dispatch_pending`. It leaves the reservation, release and deduction timestamp columns in place. If migration failed partway and status is still Pending, capture the actual schema and use the staged recovery plan with the database owner. A normal Laravel rollback requires a recorded migration.

## First real Steadfast payout

Have finance reconcile the original merchant statement against the bank credit. Record the payout and bank references, bank date and actual received amount. Prepare the consignment CSV with this header.

```csv
order_reference,consignment_id,gross_cod,fees,adjustments
```

Use positive fees and signed adjustments. Expected net is gross COD minus fees plus adjustments. Variance is **bank received minus expected net**, so a negative variance means the bank paid less. For a report-only historical payout where the COD was already posted as an order payment, add the optional `cod_already_recorded` column and enter `1` for the matched rows. Use a POS account only for a verified bank deposit that still needs a credit. The reported ৳70,000 payout remains unverified until its matching merchant statement and bank credit are available.
