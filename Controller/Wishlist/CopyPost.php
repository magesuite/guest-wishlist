<?php

declare(strict_types=1);

namespace MageSuite\GuestWishlist\Controller\Wishlist;

class CopyPost implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\Controller\Result\RedirectFactory $redirectFactory,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \MageSuite\GuestWishlist\Service\CopySharedWishlist $copySharedWishlist
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        try {
            $copiedItemsCount = $this->copySharedWishlist->execute((string)$this->request->getParam('sharing_code'));
            $this->messageManager->addSuccessMessage(__('%1 product(s) have been added to your wish list.', $copiedItemsCount));
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this->redirectFactory->create()->setPath('wishlist/index/index');
    }
}
