<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Coupon;
use App\Entity\Employee;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class CouponVoter extends Voter
{
    public const CAN_REDEEM = 'CAN_REDEEM';
    public const CAN_CANCEL = 'CAN_CANCEL';

    public function __construct(
        private readonly Security $security
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::CAN_REDEEM, self::CAN_CANCEL], true)
            && $subject instanceof Coupon;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Employee) {
            return false;
        }

        /** @var Coupon $coupon */
        $coupon = $subject;

        return match ($attribute) {
            self::CAN_REDEEM => $coupon->isActive(),
            self::CAN_CANCEL => $this->security->isGranted('ROLE_MANAGER') && $coupon->isActive(),
            default => false,
        };
    }
}