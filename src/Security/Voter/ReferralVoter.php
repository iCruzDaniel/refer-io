<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Employee;
use App\Entity\Referral;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ReferralVoter extends Voter
{
    public const CAN_EDIT = 'CAN_EDIT';

    public function __construct(
        private readonly Security $security
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::CAN_EDIT && $subject instanceof Referral;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Employee) {
            return false;
        }

        /** @var Referral $referral */
        $referral = $subject;

        // ROLE_MANAGER+ can edit any referral
        if ($this->security->isGranted('ROLE_MANAGER')) {
            return true;
        }

        // The owner (referredBy) can edit their own referrals
        $referredBy = $referral->getReferredBy();

        return $referredBy !== null && $referredBy->getId() === $user->getId();
    }
}