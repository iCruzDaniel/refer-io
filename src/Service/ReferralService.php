<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Employee;
use App\Entity\Referral;
use Doctrine\ORM\EntityManagerInterface;

class ReferralService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public function create(Employee $employee, array $data): Referral
    {
        $referral = new Referral();
        $referral->setReferredBy($employee);
        $referral->setOrganization($employee->getOrganization());
        $referral->setCustomerName($data['customerName']);
        $referral->setCustomerEmail($data['customerEmail']);
        $referral->setCustomerPhone($data['customerPhone'] ?? null);
        $referral->setNotes($data['notes'] ?? null);
        $referral->setStatus(Referral::STATUS_PENDING);

        $this->entityManager->persist($referral);
        $this->entityManager->flush();

        return $referral;
    }

    public function changeStatus(Referral $referral, string $newStatus): void
    {
        $validTransitions = [
            Referral::STATUS_PENDING => [Referral::STATUS_CONTACTED, Referral::STATUS_REJECTED, Referral::STATUS_EXPIRED],
            Referral::STATUS_CONTACTED => [Referral::STATUS_CONVERTED, Referral::STATUS_REJECTED, Referral::STATUS_EXPIRED],
        ];

        $currentStatus = $referral->getStatus();
        if (!isset($validTransitions[$currentStatus]) || !in_array($newStatus, $validTransitions[$currentStatus], true)) {
            throw new \InvalidArgumentException(sprintf(
                'Transición de estado no válida: de %s a %s',
                $currentStatus,
                $newStatus
            ));
        }

        $referral->setStatus($newStatus);
        $this->entityManager->flush();
    }
}