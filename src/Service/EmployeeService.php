<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Employee;
use App\Entity\Organization;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class EmployeeService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function create(array $data): Employee
    {
        $employee = new Employee();
        $employee->setEmail($data['email']);
        $employee->setFirstName($data['firstName']);
        $employee->setLastName($data['lastName']);
        $employee->setHierarchyLevel($data['hierarchyLevel']);
        $employee->setOrganization($data['organization']);
        $employee->setActive($data['active'] ?? true);
        $employee->setRoles($data['roles'] ?? ['ROLE_EMPLOYEE']);
        $employee->setPassword($this->passwordHasher->hashPassword($employee, $data['password']));

        $this->entityManager->persist($employee);
        $this->entityManager->flush();

        return $employee;
    }

    public function update(Employee $employee, array $data): Employee
    {
        $employee->setEmail($data['email']);
        $employee->setFirstName($data['firstName']);
        $employee->setLastName($data['lastName']);
        $employee->setHierarchyLevel($data['hierarchyLevel']);
        $employee->setOrganization($data['organization']);
        $employee->setActive($data['active'] ?? true);
        $employee->setRoles($data['roles'] ?? ['ROLE_EMPLOYEE']);

        if (!empty($data['password'])) {
            $employee->setPassword($this->passwordHasher->hashPassword($employee, $data['password']));
        }

        $this->entityManager->flush();

        return $employee;
    }

    public function toggleActive(Employee $employee): void
    {
        $employee->setActive(!$employee->isActive());
        $this->entityManager->flush();
    }
}