import { expect, test } from "@playwright/test";

import { addToCart, guestDetails } from "../pages/storefront";

// TWO-27634: the shop resolves the registry's region to its own zone, read
// through OpenCart's zone model, and the pick selects that zone. Kept out of
// the shared helper because the upgrade smoke runs the checkout spec against
// the last release, which adds no zone.
test("a picked company's region selects the shop's zone", async ({ page }) => {
  const details = page.waitForResponse((response) => response.url().includes("companyDetails"));
  await addToCart(page, 1);
  await guestDetails(page, "E2E Trad");

  const zoneId = (await (await details).json()).addresses?.[0]?.zone_id;
  expect(typeof zoneId, "the relay adds the zone the region names").toBe("number");
  await expect(page.locator("#input-shipping-zone"), "that zone is selected").toHaveValue(String(zoneId));
  await expect(page.locator("#input-shipping-zone option:checked"), "and it is the region's zone").toHaveText("Greater London");
});
