<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Benefit;
use App\Entity\Employee;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;

class BenefitService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public function create(array $data): Benefit
    {
        $benefit = new Benefit();
        $benefit->setName($data['name']);
        $benefit->setDescription($data['description'] ?? null);
        $benefit->setType($data['type']);
        $benefit->setValue($data['value']);
        $benefit->setMaxValue($data['maxValue']);
        $benefit->setMinHierarchyLevelRequired($data['minHierarchyLevelRequired']);
        $benefit->setValidFrom($data['validFrom'] ?? null);
        $benefit->setValidTo($data['validTo'] ?? null);
        $benefit->setActive($data['active'] ?? true);
        $benefit->setOrganization($data['organization']);

        $this->entityManager->persist($benefit);
        $this->entityManager->flush();

        return $benefit;
    }

    public function update(Benefit $benefit, array $data): Benefit
    {
        $benefit->setName($data['name']);
        $benefit->setDescription($data['description'] ?? null);
        $benefit->setType($data['type']);
        $benefit->setValue($data['value']);
        $benefit->setMaxValue($data['maxValue']);
        $benefit->setMinHierarchyLevelRequired($data['minHierarchyLevelRequired']);
        $benefit->setValidFrom($data['validFrom'] ?? null);
        $benefit->setValidTo($data['validTo'] ?? null);
        $benefit->setActive($data['active'] ?? true);

        $this->entityManager->flush();

        return $benefit;
    }

    public function toggleActive(Benefit $benefit): void
    {
        $benefit->setActive(!$benefit->isActive());
        $this->entityManager->flush();
    }

    public function getAvailableForEmployee(Employee $employee): Collection
    {
        $now = new \DateTime();
        $qb = $this->entityManager->getRepository(Benefit::class)->createQueryBuilder('b')
            ->where('b.active = true')
            ->andWhere('b.minHierarchyLevelRequired <= :level')
            ->andWhere('(b.validFrom IS NULL OR b.validFrom <= :now)')
            ->andWhere('(b.validTo IS NULL OR b.validTo >= :now)')
            ->setParameter('level', $employee->getHierarchyLevel())
            ->setParameter('now', $now)
            ->orderBy('b.name', 'ASC');

        return new ArrayCollection($qb->getQuery()->getResult());
    }
}