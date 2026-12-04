<?php

declare(strict_types=1);

namespace MageSuite\GuestWishlist\Controller\Wishlist;

class Copy implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public function __construct(
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Framework\View\Result\PageFactory $pageFactory,
        protected \Magento\Framework\Controller\Result\RedirectFactory $redirectFactory,
        protected \Magento\Framework\Message\ManagerInterface $messageManager,
        protected \MageSuite\GuestWishlist\Service\CopySharedWishlist $copySharedWishlist
    ) {}

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        try {
            $this->copySharedWishlist->getSharedWishlist((string)$this->request->getParam('sharing_code'));
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());

            return $this->redirectFactory->create()->setPath('wishlist/index/index');
        }

        $page = $this->pageFactory->create();
        $page->getConfig()->getTitle()->set(__('Copy Wish List'));

        return $page;
    }
}
