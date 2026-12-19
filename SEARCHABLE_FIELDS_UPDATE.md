# FMS v1.9 — Searchable Select Update

## Existing installation (Windows / PowerShell)
Stop the development server with Ctrl+C. Back up the files being replaced if you have local changes.
Extract the update ZIP **into the existing FMS_v1.9 directory containing artisan**, accepting replacement of matching files.
The ZIP is a patch, not a complete Laravel installation. It contains no database, .env, runtime assets, vendor, or node_modules.

```powershell
cd "$env:USERPROFILE\Desktop\FMS_v1.9"
php artisan optimize:clear
php artisan serve --port=8001
```

Open http://127.0.0.1:8001 and refresh with Ctrl+F5. No npm build, Composer install, migration, seed, new accounts, or database reset is needed for this patch.

## Changes
- Single searchable combobox for the point, beneficiary and funding source on operations screens.
- The same reusable control in correction operation selection, history donor filter, quick addition of beneficiary, master data point selection and report filters.
- Immediate local matching of Arabic/English names, addresses, plates and responsible persons; Arabic and Persian digits, case and common Arabic spelling variants are normalized. No server search request on each character.
- Selection sends the existing record ID to Livewire. Existing server-side authorization, transaction validations, duplicate checks and ledger behavior remain unchanged.
- The beneficiary options are still constrained by selected point and type. Correction keeps original inactive beneficiary available only when the original point is selected.
- Existing donor balances and alternative-source buttons continue to use existing Livewire values.
- Uses the Alpine runtime already included in Livewire, with local JavaScript and CSS. No external CDN or extra dependency.
- Report selection does not change the applied report until "عرض التقرير", as before.

## Checks
The standalone JavaScript checks passed (10/10). Run locally if desired:
```powershell
node --test tests/JavaScript/searchable-select.test.cjs
php artisan test --filter=SearchableFieldsTest
```
The PHP test has been prepared but could not be run in the development environment because PHP and Composer were unavailable. The full Laravel/Livewire browser flow must still be verified on your installation.

Manual checks:
1. Open fuel issue, click the point field, and verify a single field lists the points. Type part of a name or address and select a matching point.
2. Verify the beneficiary shows cars/generators only for the selected point and type. Search by plate/name/person. Change point and verify that the selected beneficiary clears.
3. Choose a beneficiary and verify automatic fuel type, then search/select a donor and verify its balance and alternatives.
4. Search for something nonexistent: the list must show "لا توجد نتائج مطابقة". No arbitrary text should become a selected record.
5. Verify keyboard arrows/Enter, click outside and Escape. Verify add (+) controls select the newly created record.
6. Check receipt, correction, master data and report filters. Verify successful save resets the fields.
7. Verify the duplicate warning and stock rules still work. Do not use real operations for these checks.
