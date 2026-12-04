<?php

declare(strict_types=1);

namespace MageSuite\GuestWishlist\Test\Integration\Model\ItemCarrier;

#[
    \Magento\TestFramework\Fixture\AppArea('frontend'),
    \Magento\TestFramework\Fixture\DbIsolation(true),
    \Magento\TestFramework\Fixture\DataFixture('Magento/Catalog/_files/product_simple.php'),
    \Magento\TestFramework\Fixture\DataFixture('MageSuite_GuestWishlist::Test/Integration/_files/guest_wishlist.php')
]
class AddAllItemsRedirectTest extends \PHPUnit\Framework\TestCase
{
    protected const SHARING_CODE = 'guest_wishlist';

    protected ?\Magento\TestFramework\ObjectManager $objectManager = null;
    protected ?\Magento\Wishlist\Model\ItemCarrier $itemCarrier = null;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\ObjectManager::getInstance();
        $this->itemCarrier = $this->objectManager->create(\Magento\Wishlist\Model\ItemCarrier::class);
    }

    public function testGuestIsRedirectedToOwnWishlist(): void
    {
        $this->objectManager->get(\MageSuite\GuestWishlist\Service\CookieBasedWishlistProvider::class)->setCookieWithSharingCode(self::SHARING_CODE);
        $wishlist = $this->loadWishlist();

        $redirect = $this->itemCarrier->moveAllToCart($wishlist, null);

        $this->assertEquals(sprintf('http://localhost/index.php/wishlist/index/index/wishlist_id/%s/', $wishlist->getId()), $redirect);
    }

    public function testGuestIsNotTreatedAsOwnerOfForeignWishlist(): void
    {
        $this->objectManager->get(\MageSuite\GuestWishlist\Service\CookieBasedWishlistProvider::class)->setCookieWithSharingCode('another_guest_wishlist');
        $wishlist = $this->loadWishlist();

        $redirect = $this->itemCarrier->moveAllToCart($wishlist, null);

        $this->assertEquals(sprintf('http://localhost/index.php/wishlist/shared/index/code/%s/', self::SHARING_CODE), $redirect);
        $this->assertSame(1, (int)$this->loadWishlist()->getItemsCount());
    }

    protected function loadWishlist(): \Magento\Wishlist\Model\Wishlist
    {
        return $this->objectManager->create(\Magento\Wishlist\Model\Wishlist::class)->loadByCode(self::SHARING_CODE);
    }
}
