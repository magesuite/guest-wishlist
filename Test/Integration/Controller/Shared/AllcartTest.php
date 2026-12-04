<?php

declare(strict_types=1);

namespace MageSuite\GuestWishlist\Test\Integration\Controller\Shared;

#[
    \Magento\TestFramework\Fixture\AppArea('frontend'),
    \Magento\TestFramework\Fixture\DbIsolation(true),
    \Magento\TestFramework\Fixture\DataFixture('Magento/Wishlist/_files/wishlist_shared.php')
]
class AllcartTest extends \Magento\TestFramework\TestCase\AbstractController
{
    protected const SHARING_CODE = 'fixture_unique_code';

    public function testGuestAddingAllItemsOfSharedCustomerWishlistDoesNotRemoveThem(): void
    {
        $this->reindexFixtureProductPrice();
        $this->getRequest()->setMethod(\Magento\Framework\App\Request\Http::METHOD_POST);
        $this->getRequest()->setPostValue(['code' => self::SHARING_CODE]);

        $this->dispatch('wishlist/shared/allcart');

        $this->assertSame(1, $this->countSharedWishlistItems());
    }

    protected function reindexFixtureProductPrice(): void
    {
        $product = $this->_objectManager->create(\Magento\Catalog\Api\ProductRepositoryInterface::class)->get('simple');
        $product->isObjectNew(true);
        $product->priceReindexCallback();
    }

    protected function countSharedWishlistItems(): int
    {
        $wishlist = $this->_objectManager->create(\Magento\Wishlist\Model\Wishlist::class)->loadByCode(self::SHARING_CODE);

        return $this->_objectManager->create(\Magento\Wishlist\Model\ResourceModel\Item\Collection::class)->addWishlistFilter($wishlist)->getSize();
    }
}
