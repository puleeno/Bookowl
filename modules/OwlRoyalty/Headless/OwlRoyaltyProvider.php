<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Headless;

use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\ProductCreditsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\OwlRoyalty\Service\PointsCalculator;
use PrestoWorld\Modules\OwlRoyalty\Service\GiftService;

/**
 * Headless CMS provider for OwlRoyalty module.
 * Exposes royalty data to the headless API.
 */
final class OwlRoyaltyProvider
{
    public function __construct(
        private RoyaltyRepositoryInterface $royaltyRepository,
        private GiftRepositoryInterface $giftRepository,
        private CustomerPointsRepositoryInterface $customerPointsRepository,
        private RedemptionRepositoryInterface $redemptionRepository,
        private ProductCreditsRepositoryInterface $productCreditsRepository,
        private LinkedSiteRepositoryInterface $linkedSiteRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private RoyaltyContextResolver $contextResolver,
        private PointsCalculator $pointsCalculator,
        private GiftService $giftService,
        private string $headlessBusinessId,
    ) {
    }

    public function getRoyaltyBySlug(string $slug): ?array
    {
        return $this->royaltyRepository->findBySlug($this->headlessBusinessId, $slug);
    }

    public function getRoyaltyById(string $externalId): ?array
    {
        return $this->royaltyRepository->findById($this->headlessBusinessId, $externalId);
    }

    public function getGifts(string $royaltyExternalId, bool $activeOnly = true): array
    {
        return $this->giftRepository->findByRoyalty($this->headlessBusinessId, $royaltyExternalId, $activeOnly);
    }

    public function getGift(string $royaltyExternalId, string $externalId): ?array
    {
        return $this->giftRepository->findById($this->headlessBusinessId, $royaltyExternalId, $externalId);
    }

    public function getAvailableGiftsForCustomer(string $royaltyExternalId, string $customerExternalId): array
    {
        return $this->giftService->getAvailableGifts(
            $this->headlessBusinessId,
            $royaltyExternalId,
            $customerExternalId
        );
    }

    public function getCustomerPoints(string $royaltyExternalId, string $customerExternalId): ?array
    {
        return $this->customerPointsRepository->getCustomerBalance(
            $this->headlessBusinessId,
            $royaltyExternalId,
            $customerExternalId
        );
    }

    public function getCustomerRedemptions(string $royaltyExternalId, string $customerExternalId): array
    {
        return $this->redemptionRepository->getCustomerRedemptions(
            $this->headlessBusinessId,
            $royaltyExternalId,
            $customerExternalId
        );
    }

    public function getProductCredits(string $royaltyExternalId): array
    {
        return $this->productCreditsRepository->findByRoyalty($this->headlessBusinessId, $royaltyExternalId);
    }

    public function getLinkedSites(string $royaltyExternalId): array
    {
        return $this->linkedSiteRepository->getActiveLinkedSites($this->headlessBusinessId, $royaltyExternalId);
    }

    public function getRoyaltyContext(string $slug): ?array
    {
        return $this->contextResolver->resolveBySlug($slug);
    }

    public function getHeadlessBusinessId(): string
    {
        return $this->headlessBusinessId;
    }
}