<?php

declare(strict_types=1);

namespace MageSuite\GuestWishlist\Plugin\Wishlist\Model\Wishlist;

class MarkGuestAsWishlistOwner
{
    public function __construct(
        protected \MageSuite\GuestWishlist\Service\CookieBasedWishlistProvider $cookieBasedWishlistProvider
    ) {}

    public function afterIsOwner(\Magento\Wishlist\Model\Wishlist $subject, bool $result, mixed $customerId): bool
    {
        if ($customerId) {
            return $result;
        }

        return $this->isGuestWishlistOfCurrentVisitor($subject);
    }

    protected function isGuestWishlistOfCurrentVisitor(\Magento\Wishlist\Model\Wishlist $wishlist): bool
    {
        if (!$wishlist->getId() || (int)$wishlist->getCustomerId() !== 0) {
            return false;
        }

        $guestWishlist = $this->cookieBasedWishlistProvider->getWishlist(false);

        return $guestWishlist !== null && (int)$guestWishlist->getId() === (int)$wishlist->getId();
    }
}
