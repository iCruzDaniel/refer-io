<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Benefit;
use App\Entity\Employee;
use App\Service\HierarchyPolicyService;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class BenefitVoter extends Voter
{
    public const CAN_OFFER = 'CAN_OFFER';

    public function __construct(
        private readonly HierarchyPolicyService $hierarchyPolicyService
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::CAN_OFFER && $subject instanceof Benefit;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Employee) {
            return false;
        }

        /** @var Benefit $benefit */
        $benefit = $subject;

        return $this->hierarchyPolicyService->canEmployeeOfferBenefit($user, $benefit);
    }
}