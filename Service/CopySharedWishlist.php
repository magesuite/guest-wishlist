<?php

declare(strict_types=1);

namespace MageSuite\GuestWishlist\Service;

class CopySharedWishlist
{
    public function __construct(
        protected \Magento\Wishlist\Model\WishlistFactory $wishlistFactory,
        protected \Magento\Wishlist\Model\ResourceModel\Wishlist $wishlistResource,
        protected \Magento\Customer\Model\Session $customerSession,
        protected \MageSuite\GuestWishlist\Service\CookieBasedWishlistProvider $cookieBasedWishlistProvider,
        protected \Psr\Log\LoggerInterface $logger
    ) {}

    public function getSharedWishlist(string $sharingCode): \Magento\Wishlist\Model\Wishlist
    {
        $wishlist = $this->wishlistFactory->create();

        if ($sharingCode !== '') {
            $this->wishlistResource->load($wishlist, $sharingCode, 'sharing_code');
        }

        if (!$wishlist->getId() || (int)$wishlist->getCustomerId() !== 0) {
            throw new \Magento\Framework\Exception\NoSuchEntityException(__('The shared wish list doesn\'t exist.'));
        }

        return $wishlist;
    }

    public function execute(string $sharingCode): int
    {
        $sharedWishlist = $this->getSharedWishlist($sharingCode);
        $targetWishlist = $this->getTargetWishlist();

        if ((int)$targetWishlist->getId() === (int)$sharedWishlist->getId()) {
            return 0;
        }

        return $this->copyItems($sharedWishlist, $targetWishlist);
    }

    protected function getTargetWishlist(): \Magento\Wishlist\Model\Wishlist
    {
        $customerId = (int)$this->customerSession->getCustomerId();

        if (!$customerId) {
            return $this->cookieBasedWishlistProvider->getWishlist(true);
        }

        $wishlist = $this->wishlistFactory->create();
        $wishlist->loadByCustomerId($customerId, true);

        return $wishlist;
    }

    protected function copyItems(\Magento\Wishlist\Model\Wishlist $sharedWishlist, \Magento\Wishlist\Model\Wishlist $targetWishlist): int
    {
        $copiedItemsCount = 0;

        foreach ($sharedWishlist->getItemCollection() as $item) {
            $copiedItemsCount += (int)$this->copyItem($item, $targetWishlist);
        }

        return $copiedItemsCount;
    }

    protected function copyItem(\Magento\Wishlist\Model\Item $item, \Magento\Wishlist\Model\Wishlist $targetWishlist): bool
    {
        try {
            $result = $targetWishlist->addNewItem($item->getProduct(), $item->getBuyRequest());
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->logger->warning(sprintf('Unable to copy shared wish list item %s: %s', $item->getId(), $e->getMessage()));

            return false;
        }

        return $result instanceof \Magento\Wishlist\Model\Item;
    }
}
