# Changelog

All notable changes to the Two payment extension for OpenCart will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [4.2.0] - Unreleased

The version jumps to 4.2.0 to align with the other Two plugins.

A rewrite of the extension for OpenCart 4.1. It does not run on OpenCart 3, and the 1.x extension for OpenCart 3 can no longer reach Two, so moving to OpenCart 4.1 and this version is the way to keep offering Two.

### Added
- **OpenCart 4.1 support** (TWO-26647, TWO-27172). Installs through Extensions > Installer from `two.ocmod.zip` and appears under Extensions > Payments. Supports OpenCart 4.1.0.0 and 4.1.0.4 or later, tested on each of those releases on every PHP minor from 8.1. OpenCart 4.1.0.1 to 4.1.0.3 are not supported: bugs in OpenCart itself break orders there for every payment method, so upgrade to 4.1.0.4 or later.
- **Settings in five tabs** (TWO-26649, TWO-27051). General, Checkout fields, Payment terms, Order management and Diagnostics, with the API key checked as you type and a line saying whether Two can be offered at checkout right now.
- **Company search at checkout** (TWO-26668, TWO-26721, TWO-26775). The buyer finds their company by name in the address form and the company address is filled in; the company stays with a saved address and works on the address edit form. Sole traders are guided through their own flow.
- **Optional checkout fields** (TWO-26668). Invoice email, PO number, project and department, each switched on separately, plus an optional pre-approval check before the order is placed.
- **Payment terms and the payment terms fee** (TWO-26669). The buyer chooses from the terms your Two account offers; you narrow them, set the default, and can pass Two's fee on as a surcharge per term, taxed by your own tax rules.
- **Orders with Two** (TWO-26651). An order is created with Two at checkout and placed at your confirmed status once Two accepts it. If the cart or the order changes between checkout and the buyer's return, the order is not confirmed and the buyer is asked to review it.
- **Order lifecycle from order statuses** (TWO-26652, TWO-26667). Moving an order to the statuses you map fulfils, cancels or refunds it with Two, and edits made before fulfilment are sent to Two.
- **Refunds and documents on the order page** (TWO-26667). The Two tab on an order refunds chosen lines or an amount, and downloads the invoice and the credit note.
- **Orders the buyer verified but never returned from** (TWO-26300). If a buyer passes Two's checkout and closes the tab, the order is no longer left missing: the scheduled URL, now meant to run every 15 minutes, checks it with Two after 30 minutes and places it, and the Two tab's Check status with Two button does so at once. An order Two cancelled or declined stays unplaced with a note.
- **Five languages** (TWO-26670). English, Norwegian (Bokmål), Swedish, Dutch and Spanish, in the admin and at checkout, with the payment method title and subtitle set per language.
- **Product page message and buy button** (TWO-27055). Optional: a line naming Two under the add to cart button, and a "Buy with Two" button that opens checkout with Two chosen.
- **Tax codes for 0% lines** (TWO-27058). Where Two requires a code on every 0% line (today Spain), you choose the code for each case your own tax setup produces, and pick the customer field that holds the buyer's VAT number.
- **Diagnostics** (TWO-27051). Debug logging, the last 100 error log lines with secrets hidden, an on-demand refresh of your Two merchant profile, a daily scheduled refresh, custom request headers, trusted proxies and checkout rate limiting.
- **Warning on unsupported OpenCart releases** (TWO-27238). On OpenCart 4.1.0.1 to 4.1.0.3, where bugs in OpenCart itself break orders for every payment method, the settings page shows a red banner and the Diagnostics tab a failing OpenCart version row, asking you to upgrade to 4.1.0.4 or later. On a release outside 4.1 the row says it has not been tested with the extension. Nothing is blocked: settings save and Two stays offered.
- **Order postprocessing event** (TWO-26651). A permanent, documented OpenCart event that lets your developer adjust every order request just before it is sent to Two.
- **Company autofill selects the region when the register gives it as a code** (TWO-27634). Registers send the region as an ISO 3166-2 code (Spain's `ES-B`), a bare code (Italy's `RM`) or a name (`ILE DE FRANCE`). The shop now matches it to the country's zone by the zone's code before its name, so a Spanish or Italian address no longer leaves the region unset. A region that matches no zone, or matches two, selects none.

### Changed
- **A buyer Two declines goes back to choose another payment method** (TWO-27391). Coming back from Two's checkout declined, the buyer lands on your checkout with the same cart and the message "Two could not approve this purchase. Please choose another payment method.", instead of being told the order is cancelled. The extension asks Two for the order's state rather than trusting the link, so an order Two in fact approved is still placed.
- **Two API connection** (TWO-26648). Calls Two's current API hosts, for both Sandbox and Production.
- **"What is Two?" explainer** (TWO-27110). The checkout tile shows it as a question-mark icon with the explainer in its tooltip, in place of the words.
- **Product page message and buy button** (TWO-27110). Both show the Two logo beside the Two name, as in Two's other plugins.
- **Company address autofill** (TWO-27110). Picking a company also fills the buyer's telephone with the company's registered phone, when the register has one, and writes the postcode the way its country does ("1234AB" becomes "1234 AB").
- **Tax codes on placed orders** (TWO-27110). An order keeps the tax code each 0% line was placed with, and its edits send those codes, so changing your tax code mapping, the order's addresses or a tax rule later never changes a placed order. A buyer at Two's checkout while you change the mapping can still complete the order.
- **OpenCart cron jobs** (TWO-27148). A Two job you delete on the Cron Jobs page stays deleted: the settings page adds a missing one only once after each upgrade. To stop a job for good, disable it rather than delete it.
- **Orders Two cannot take** (TWO-27369). When an order has no phone number, which Two needs, or cannot be sent to Two as it stands, the checkout tile hides the payment terms, disables Confirm and asks the buyer to choose another payment method, without asking Two. The Diagnostics tab warns when checkout does not require a phone number: turn on Telephone Display and Telephone Required under System > Settings > Option.
- **PHP 8.5** (TWO-27230). Calls to Two no longer raise a PHP 8.5 deprecation notice, which could break the admin pages and checkout when OpenCart shows errors.

### Removed
- **OpenCart 3 support.** The 1.x extension for OpenCart 3 can no longer reach Two; move to OpenCart 4.1.
