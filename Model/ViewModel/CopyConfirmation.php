<?php

declare(strict_types=1);

namespace MageSuite\GuestWishlist\Model\ViewModel;

class CopyConfirmation implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\UrlInterface $url,
        protected \MageSuite\GuestWishlist\Service\CopySharedWishlist $copySharedWishlist
    ) {}

    public function getSharingCode(): string
    {
        return (string)$this->request->getParam('sharing_code');
    }

    public function getItemsCount(): int
    {
        try {
            return (int)$this->copySharedWishlist->getSharedWishlist($this->getSharingCode())->getItemsCount();
        } catch (\Magento\Framework\Exception\NoSuchEntityException) {
            return 0;
        }
    }

    public function getConfirmUrl(): string
    {
        return $this->url->getUrl('guest_wishlist/wishlist/copyPost');
    }

    public function getCancelUrl(): string
    {
        return $this->url->getUrl('wishlist/index/index');
    }
}
