<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Organization;
use Doctrine\ORM\EntityManagerInterface;

class OrganizationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public function create(array $data): Organization
    {
        $organization = new Organization();
        $organization->setName($data['name']);
        if (isset($data['taxId'])) {
            $organization->setTaxId($data['taxId']);
        }
        $organization->setActive($data['active'] ?? true);

        $this->entityManager->persist($organization);
        $this->entityManager->flush();

        return $organization;
    }

    public function update(Organization $organization, array $data): Organization
    {
        $organization->setName($data['name']);
        if (isset($data['taxId'])) {
            $organization->setTaxId($data['taxId']);
        }
        $organization->setActive($data['active'] ?? true);

        $this->entityManager->flush();

        return $organization;
    }

    public function toggleActive(Organization $organization): void
    {
        $organization->setActive(!$organization->isActive());
        $this->entityManager->flush();
    }
}