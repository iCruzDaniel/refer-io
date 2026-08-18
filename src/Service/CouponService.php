<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Benefit;
use App\Entity\Coupon;
use App\Entity\Employee;
use App\Entity\Referral;
use Doctrine\ORM\EntityManagerInterface;

class CouponService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly HierarchyPolicyService $hierarchyPolicyService
    ) {
    }

    /**
     * Issues a new Coupon for a Referral using a Benefit.
     *
     * Validates (defense in depth, independent of voters):
     *   1. The employee's hierarchy level allows offering the benefit.
     *   2. The applied discount never exceeds the benefit's maxValue.
     *   3. The benefit is active.
     *
     * The returned Coupon is NOT flushed; the caller is responsible for
     * persisting it.
     */
    public function issueCoupon(Employee $employee, Referral $referral, Benefit $benefit, float $discountValue): Coupon
    {
        if (!$this->hierarchyPolicyService->canEmployeeOfferBenefit($employee, $benefit)) {
            throw new \InvalidArgumentException(
                'No puedes ofrecer este beneficio: tu nivel jerárquico es insuficiente.'
            );
        }

        if ($discountValue > (float) $benefit->getMaxValue()) {
            throw new \InvalidArgumentException(
                sprintf(
                    'El descuento aplicado (%.2f) supera el valor máximo permitido (%.2f).',
                    $discountValue,
                    (float) $benefit->getMaxValue()
                )
            );
        }

        if (!$benefit->isActive()) {
            throw new \InvalidArgumentException('El beneficio seleccionado no está activo.');
        }

        $coupon = new Coupon();
        $coupon->setCode($this->generateUniqueCode());
        $coupon->setReferral($referral);
        $coupon->setBenefit($benefit);
        $coupon->setIssuedBy($employee);
        $coupon->setDiscountValueApplied(number_format($discountValue, 2, '.', ''));
        $coupon->setStatus(Coupon::STATUS_ACTIVE);
        $coupon->setExpiresAt((new \DateTime())->modify('+30 days'));

        return $coupon;
    }

    /**
     * Redeems an active coupon (ACTIVE -> USED).
     */
    public function redeemCoupon(Coupon $coupon, string $redeemedBy): void
    {
        if (!$coupon->isActive()) {
            throw new \InvalidArgumentException('El cupón no está activo y no puede canjearse.');
        }

        if ($coupon->getExpiresAt() < new \DateTime()) {
            throw new \InvalidArgumentException('El cupón ha caducado y no puede canjearse.');
        }

        $coupon->setStatus(Coupon::STATUS_USED);
        $coupon->setUsedAt(new \DateTime());
        $coupon->setRedeemedBy($redeemedBy);

        $this->entityManager->flush();
    }

    /**
     * Cancels an active coupon (ACTIVE -> CANCELLED).
     */
    public function cancelCoupon(Coupon $coupon): void
    {
        if (!$coupon->isActive()) {
            throw new \InvalidArgumentException('El cupón no está activo y no puede cancelarse.');
        }

        $coupon->setStatus(Coupon::STATUS_CANCELLED);

        $this->entityManager->flush();
    }

    /**
     * Generates a unique coupon code in the RFIO-XXXXXXXX format.
     */
    public function generateUniqueCode(): string
    {
        do {
            $code = 'RFIO-' . strtoupper(bin2hex(random_bytes(4)));
            $existing = $this->entityManager->getRepository(Coupon::class)->findOneBy(['code' => $code]);
        } while ($existing !== null);

        return $code;
    }
}