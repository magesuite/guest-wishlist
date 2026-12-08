# MageSuite_GuestWishlist

## Overview

- Module: `MageSuite_GuestWishlist`
- Namespace: `MageSuite\GuestWishlist`
- Package: `creativestyle/magesuite-guest-wishlist`
- GitLab repo: `magesuite/guest-wishlist`
- Project: reusable MageSuite module
- Depends on:
  - `Magento_Wishlist`: preferences, plugins and `wishlist` table changes
  - `Magento_Customer` (not declared): customer session, `customer_login` event
  - `MageSuite_ThemeHelpers` (not declared, not in composer): `Block\Icon` in `copy_wishlist_link.phtml`
- Admin config: MageSuite tab, section `guest_wishlist`
- ACL: `MageSuite_GuestWishlist::config_guest_wishlist`
- Config reader: `Helper/Configuration.php`

## Summary

Lets guests use the Magento wish list without logging in: a guest wish list is a `wishlist` row with `customer_id = 0`, identified by its sharing code stored in the `wishlist` cookie. It merges the guest list into the customer's list on login (without duplicates), shows guests a link to copy their list into another browser behind a confirmation page, counts guest items in the header, and removes empty and expired guest lists by cron.

## Features

### 1. Cookie-based guest wish list (KRG-3465, LOWA-548, NKD-3535)

- Entry: `Controller/WishlistProvider.php` (preference for `Magento\Wishlist\Controller\WishlistProviderInterface`, global), `Service/CookieBasedWishlistProvider.php`
- Config: `guest_wishlist/general/cookie_lifetime` (minutes, default scope), default `525600` (1 year)
- DB: `etc/db_schema.xml` disables the `wishlist.customer_id` FK to `customer_entity` and its unique key, adds plain indexes on `customer_id` and `sharing_code`
- Logic:
  - guest without `customer_id`: wish list = `wishlist` row loaded by cookie `wishlist` (sharing code) with `customer_id = 0`
  - a new guest list is created only on `wishlist_index_add` and `wishlist_index_fromcart`; `wishlist_index_index` renders an empty unsaved list instead
  - a `wishlist_id` param that is not the visitor's own list returns `false`
  - cookie: public, `Secure`, session cookie path/domain, no `HttpOnly`
- Gotchas:
  - creating a list on every section load caused extra Varnish traffic (KRG-3465): keep creation limited to the add actions
  - many rows share `customer_id = 0`; never treat `customer_id = 0` as "no wish list"
  - LOWA-548 asked for `Secure` and `HttpOnly`; only `Secure` is set

### 2. Guest access to wish list controllers

- Entry: preference `Model/Wishlist/AuthenticationState.php` (always disabled, global); preference `Block/Customer/Wishlist.php` (skips parent's login check in `_toHtml`); plugin `Plugin/Wishlist/Controller/AbstractIndex/RemoveRedirectHeader.php` before `dispatch` on `Magento\Wishlist\Controller\AbstractIndex` (global, sortOrder 20)
- Logic:
  - `customerSession->authenticate()` still runs and sets a login redirect; the plugin resets status to 200 and removes `Location`
- Gotchas:
  - the preferences affect every store and project using the package; wish list pages never require login

### 3. Ownership and edits through sharing code (MGS-5401, MGS-5067, MGS-5897)

- Why: guest sharing codes allowed updating customer-owned items; edit qty / update options failed for guests
- Entry: `Plugin/Wishlist/Model/Wishlist/MarkGuestAsWishlistOwner.php` after `isOwner` on `Magento\Wishlist\Model\Wishlist` (frontend, sortOrder 10)
- Logic:
  - for an empty customer id, owner only if the list is a guest list (`customer_id = 0`) and is the visitor's cookie list
- Gotchas:
  - covered by `UpdateItemOptionsTest` (stolen sharing code) and `AddAllItemsRedirectTest` (foreign list)

### 4. Duplicate-safe item save (MGS-4122, NKD-3535, MGS-5067)

- Entry: `Plugin/Wishlist/Model/Item/SkipSaveIfItemExists.php` around `save` on `Magento\Wishlist\Model\Item` (frontend, sortOrder 10)
- Logic:
  - when the same wish list already has the product with the same `simple_product` option in a store of the same website, the existing item is returned and nothing is saved
  - deleted items and the item itself are skipped
- Gotchas:
  - `Service/WishlistMerger.php` relies on the returned item id differing from the saved one to delete the guest duplicate; the plugin is frontend-only, so merging outside the frontend area keeps duplicates

### 5. Merge on login (MGS-4122)

- Entry: `Observer/MergeWishlistAfterLogin.php` on `customer_login` (`etc/events.xml`, global)
- Logic:
  - moves each guest item to the customer's wish list (created if missing) by changing `wishlist_id` and saving; duplicates are deleted
  - the empty guest list row stays and is removed later by the cron

### 6. Copy wish list to another browser (MGS-5897)

- Why: security report (CSRF): opening a copy link changed the visitor's wish list
- Entry: block `wishlist.link.copy` (`Block/Customer/Wishlist/Guest/CopyWishlistLink.php`, view model `Model/ViewModel/CopyWishlistLink.php`) in `view/frontend/layout/wishlist_index_index.xml`; GET `guest_wishlist/wishlist/copy` (`Controller/Wishlist/Copy.php`, confirmation page `guest_wishlist_wishlist_copy.xml` + `copy_confirmation.phtml`); POST `guest_wishlist/wishlist/copyPost` (`Controller/Wishlist/CopyPost.php`, form key); service `Service/CopySharedWishlist.php`
- Logic:
  - link shown only to guests with a non-empty list; contains the guest list's sharing code
  - only guest lists (`customer_id = 0`) can be copied; target is the customer's list or the visitor's guest list (created if missing)
  - items are added with `addNewItem()` and their buy request; failures are logged and skipped; copying a list into itself does nothing

### 7. Header count and cart for guests

- Entry: `Plugin/Wishlist/Helper/Data/CountItemsForGuestWishlist.php` around `getItemCount`, `Plugin/Wishlist/Helper/Data/AllowGuestWishlistInCart.php` around `isAllowInCart` (both `Magento\Wishlist\Helper\Data`, frontend, sortOrder 10 / 20)
- Logic:
  - guest count = in-stock items of the cookie list; sum of qty when `wishlist/wishlist_link/use_qty` is on
  - `isAllowInCart` only checks `isAllow()` (wish list enabled), not the login

### 8. Account links for guests

- Entry: `Plugin/Wishlist/Controller/Index/Index/AddLayoutHandlerForGuestWishlist.php` after `execute` on `Magento\Wishlist\Controller\Index\Index` (frontend, sortOrder 10); handle `view/frontend/layout/guest_wishlist_handle.xml`
- Config: `guest_wishlist/general/show_account_links_for_guest`, default `1`
- Logic:
  - with the option off, guests get handle `guest_wishlist_handle`, which removes `sticky.menu.wrapper` (theme-creativeshop's account sidebar container)

### 9. Cleanup cron (HAAR-4896)

- Entry: `Cron/WishlistsCleanup.php`, job `clean_wishlists` (`etc/crontab.xml`, group `default`)
- Config: `guest_wishlist/general/wishlists_cleanup_cron_expression` default `25 1 * * *`, `empty_wishlists_retention_period` (days) default `1`
- DB: `Model/ResourceModel/Wishlist.php::removeOlderThan()` deletes from `wishlist` by `updated_at` and `customer_id = 0`
- Logic:
  - empty guest lists older than the retention period are deleted
  - all guest lists older than the cookie lifetime (minutes / 1440, rounded down) are deleted; a lifetime under one day disables this step

## Known inaccuracies

- `etc/changelog.xml` ends at 1.2.5; 1.2.1 and 1.2.3 both cite MGS-4122, and 1.2.5 cites KRA-492, which is a translation ticket
- the copy confirmation commit cites MGS-5898 (unrelated ticket); its branch and the security report are MGS-5897
- `copy_wishlist_link.phtml` prints the copy URL and labels with `/* @noEscape */`
- `Observer/MergeWishlistAfterLogin.php` docblock types `$wishlistMerger` as a non-existent `Test\Integration\Controller\WishlistMerger`
- `README.md` only links to a Confluence page

## Tests

- `Test/Integration/`: guest add, wish list page as guest, shared list add-all, update item options (incl. stolen sharing code), copy (confirmation, POST, invalid form key), merge after login, cleanup cron, guest item count, add-all redirect ownership
- `Test/Plugin/Model/Item/SkipSaveIfItemExistsTest.php` (namespace `Test\Integration\...`, outside `Test/Integration/`)
- `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-guest-wishlist/Test/` (run as in `mgs-cli`)
- Not covered: account links handle, `RemoveRedirectHeader`, cookie flags
