<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Entity\Benefit;
use App\Entity\Employee;
use App\Entity\Organization;
use App\Service\HierarchyPolicyService;
use PHPUnit\Framework\TestCase;

class HierarchyPolicyServiceTest extends TestCase
{
    private HierarchyPolicyService $service;

    protected function setUp(): void
    {
        $this->service = new HierarchyPolicyService();
    }

    public function testEmployeeLevel1CannotOfferBenefitRequiringLevel3(): void
    {
        $employee = $this->createEmployee(1);
        $benefit = $this->createBenefit(3);

        $result = $this->service->canEmployeeOfferBenefit($employee, $benefit);

        $this->assertFalse($result);
    }

    public function testEmployeeLevel3CanOfferBenefitRequiringLevel3(): void
    {
        $employee = $this->createEmployee(3);
        $benefit = $this->createBenefit(3);

        $result = $this->service->canEmployeeOfferBenefit($employee, $benefit);

        $this->assertTrue($result);
    }

    public function testEmployeeLevel4CanOfferBenefitRequiringLevel1(): void
    {
        $employee = $this->createEmployee(4);
        $benefit = $this->createBenefit(1);

        $result = $this->service->canEmployeeOfferBenefit($employee, $benefit);

        $this->assertTrue($result);
    }

    public function testEmployeeLevel2CannotOfferBenefitRequiringLevel3(): void
    {
        $employee = $this->createEmployee(2);
        $benefit = $this->createBenefit(3);

        $result = $this->service->canEmployeeOfferBenefit($employee, $benefit);

        $this->assertFalse($result);
    }

    public function testEmployeeLevel2CanOfferBenefitRequiringLevel2(): void
    {
        $employee = $this->createEmployee(2);
        $benefit = $this->createBenefit(2);

        $result = $this->service->canEmployeeOfferBenefit($employee, $benefit);

        $this->assertTrue($result);
    }

    public function testEmployeeLevel1CanOfferBenefitRequiringLevel1(): void
    {
        $employee = $this->createEmployee(1);
        $benefit = $this->createBenefit(1);

        $result = $this->service->canEmployeeOfferBenefit($employee, $benefit);

        $this->assertTrue($result);
    }

    private function createEmployee(int $hierarchyLevel): Employee
    {
        $employee = new Employee();
        $employee->setEmail('test' . $hierarchyLevel . '@example.com');
        $employee->setFirstName('Test');
        $employee->setLastName('Employee');
        $employee->setHierarchyLevel($hierarchyLevel);
        $employee->setRoles(['ROLE_EMPLOYEE']);
        $employee->setActive(true);
        $employee->setOrganization($this->createOrganization());

        return $employee;
    }

    private function createBenefit(int $minHierarchyLevelRequired): Benefit
    {
        $benefit = new Benefit();
        $benefit->setName('Test Benefit');
        $benefit->setType(Benefit::TYPE_PERCENTAGE);
        $benefit->setValue('10.00');
        $benefit->setMaxValue('15.00');
        $benefit->setMinHierarchyLevelRequired($minHierarchyLevelRequired);
        $benefit->setActive(true);
        $benefit->setOrganization($this->createOrganization());

        return $benefit;
    }

    private function createOrganization(): Organization
    {
        $organization = new Organization();
        $organization->setName('Test Organization');
        $organization->setActive(true);

        return $organization;
    }
}