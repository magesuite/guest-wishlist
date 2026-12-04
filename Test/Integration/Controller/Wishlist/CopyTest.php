<?php

declare(strict_types=1);

namespace MageSuite\GuestWishlist\Test\Integration\Controller\Wishlist;

#[
    \Magento\TestFramework\Fixture\AppArea('frontend'),
    \Magento\TestFramework\Fixture\DbIsolation(true),
    \Magento\TestFramework\Fixture\DataFixture('Magento/Catalog/_files/product_simple.php'),
    \Magento\TestFramework\Fixture\DataFixture('MageSuite_GuestWishlist::Test/Integration/_files/guest_wishlist.php')
]
class CopyTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected const SHARING_CODE = 'guest_wishlist';

    protected ?\MageSuite\GuestWishlist\Service\CookieBasedWishlistProvider $cookieBasedWishlistProvider = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cookieBasedWishlistProvider = $this->_objectManager->get(\MageSuite\GuestWishlist\Service\CookieBasedWishlistProvider::class);
    }

    public function testOpeningCopyLinkOnlyAsksForConfirmation(): void
    {
        $this->dispatch(sprintf('guest_wishlist/wishlist/copy/sharing_code/%s', self::SHARING_CODE));

        $this->assertStringContainsString('guest_wishlist/wishlist/copyPost', $this->getResponse()->getBody());
        $this->assertNull($this->cookieBasedWishlistProvider->getWishlist(false));
    }

    public function testConfirmingCopyAddsItemsToVisitorsOwnWishlist(): void
    {
        $formKey = $this->_objectManager->get(\Magento\Framework\Data\Form\FormKey::class)->getFormKey();
        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue(['sharing_code' => self::SHARING_CODE, 'form_key' => $formKey]);

        $this->dispatch('guest_wishlist/wishlist/copyPost');

        $visitorWishlist = $this->cookieBasedWishlistProvider->getWishlist(false);
        $sharedWishlist = $this->getSharedWishlist();

        $this->assertNotNull($visitorWishlist);
        $this->assertNotSame((int)$sharedWishlist->getId(), (int)$visitorWishlist->getId());
        $this->assertSame(1, (int)$visitorWishlist->getItemsCount());
        $this->assertSame(1, (int)$sharedWishlist->getItemsCount());
    }

    public function testCopyWithInvalidFormKeyIsRejected(): void
    {
        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue(['sharing_code' => self::SHARING_CODE, 'form_key' => 'invalid-form-key']);

        $wishlistItemsCountBefore = $this->countWishlistItems();

        $this->dispatch('guest_wishlist/wishlist/copyPost');

        $this->assertSame($wishlistItemsCountBefore, $this->countWishlistItems());
    }

    protected function countWishlistItems(): int
    {
        return $this->_objectManager->create(\Magento\Wishlist\Model\ResourceModel\Item\Collection::class)->getSize();
    }

    protected function getSharedWishlist(): \Magento\Wishlist\Model\Wishlist
    {
        $wishlist = $this->_objectManager->create(\Magento\Wishlist\Model\Wishlist::class);
        $wishlist->load(self::SHARING_CODE, 'sharing_code');

        return $wishlist;
    }
}
