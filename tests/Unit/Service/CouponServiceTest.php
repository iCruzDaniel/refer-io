<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Entity\Benefit;
use App\Entity\Coupon;
use App\Entity\Employee;
use App\Entity\Organization;
use App\Entity\Referral;
use App\Service\CouponService;
use App\Service\HierarchyPolicyService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

class CouponServiceTest extends TestCase
{
    private CouponService $service;
    private EntityManagerInterface $entityManager;
    private HierarchyPolicyService $hierarchyPolicyService;

    protected function setUp(): void
    {
        $this->entityManager = $this->createStub(EntityManagerInterface::class);
        $this->hierarchyPolicyService = new HierarchyPolicyService();
        $this->service = new CouponService($this->entityManager, $this->hierarchyPolicyService);
    }

    public function testDiscountValueAppliedNeverExceedsBenefitMaxValue(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00'); // maxValue = 25.00

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('supera el valor máximo permitido');

        $this->service->issueCoupon($employee, $referral, $benefit, 30.00); // 30.00 > 25.00
    }

    public function testEmployeeCannotIssueCouponForBenefitAboveTheirHierarchy(): void
    {
        $employee = $this->createEmployee(1); // Level 1
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00'); // Requires level 3

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('tu nivel jerárquico es insuficiente');

        $this->service->issueCoupon($employee, $referral, $benefit, 10.00);
    }

    public function testCouponCodeStartsWithRFIO(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $this->configureRepositoryToReturnNull();

        $coupon = $this->service->issueCoupon($employee, $referral, $benefit, 20.00);

        $this->assertStringStartsWith('RFIO-', $coupon->getCode());
    }

    public function testCouponExpiresAtIsSetTo30DaysFromNow(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $this->configureRepositoryToReturnNull();

        $coupon = $this->service->issueCoupon($employee, $referral, $benefit, 20.00);

        $expiresAt = $coupon->getExpiresAt();
        $now = new \DateTime();
        $expectedExpiresAt = (clone $now)->modify('+30 days');

        // Allow 1 second tolerance
        $this->assertLessThanOrEqual(1, abs($expiresAt->getTimestamp() - $expectedExpiresAt->getTimestamp()));
    }

    public function testExpiredCouponCannotBeRedeemed(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $this->configureRepositoryToReturnNull();

        $coupon = $this->service->issueCoupon($employee, $referral, $benefit, 20.00);
        $coupon->setExpiresAt((new \DateTime())->modify('-1 day')); // Expired yesterday
        $coupon->setStatus(Coupon::STATUS_ACTIVE);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ha caducado');

        $this->service->redeemCoupon($coupon, 'test@example.com');
    }

    public function testUsedCouponCannotBeRedeemedAgain(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $this->configureRepositoryToReturnNull();

        $coupon = $this->service->issueCoupon($employee, $referral, $benefit, 20.00);
        $coupon->setStatus(Coupon::STATUS_USED);
        $coupon->setUsedAt(new \DateTime());

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('no está activo');

        $this->service->redeemCoupon($coupon, 'test@example.com');
    }

    public function testCancelledCouponCannotBeRedeemed(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $this->configureRepositoryToReturnNull();

        $coupon = $this->service->issueCoupon($employee, $referral, $benefit, 20.00);
        $coupon->setStatus(Coupon::STATUS_CANCELLED);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('no está activo');

        $this->service->redeemCoupon($coupon, 'test@example.com');
    }

    public function testIssueCouponWithValidData(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $this->configureRepositoryToReturnNull();

        $coupon = $this->service->issueCoupon($employee, $referral, $benefit, 20.00);

        $this->assertInstanceOf(Coupon::class, $coupon);
        $this->assertEquals($employee, $coupon->getIssuedBy());
        $this->assertEquals($referral, $coupon->getReferral());
        $this->assertEquals($benefit, $coupon->getBenefit());
        $this->assertEquals('20.00', $coupon->getDiscountValueApplied());
        $this->assertEquals(Coupon::STATUS_ACTIVE, $coupon->getStatus());
        $this->assertStringStartsWith('RFIO-', $coupon->getCode());
    }

    public function testIssueCouponWithInactiveBenefitThrowsException(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');
        $benefit->setActive(false);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('no está activo');

        $this->service->issueCoupon($employee, $referral, $benefit, 20.00);
    }

    public function testRedeemCouponSetsCorrectValues(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $em = $this->createMock(EntityManagerInterface::class);
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(null);
        $em->method('getRepository')->willReturn($repository);
        $em->expects($this->once())->method('flush');

        $service = new CouponService($em, $this->hierarchyPolicyService);
        $coupon = $service->issueCoupon($employee, $referral, $benefit, 20.00);

        $service->redeemCoupon($coupon, 'cashier@example.com');

        $this->assertEquals(Coupon::STATUS_USED, $coupon->getStatus());
        $this->assertNotNull($coupon->getUsedAt());
        $this->assertEquals('cashier@example.com', $coupon->getRedeemedBy());
    }

    public function testCancelCouponSetsCorrectStatus(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $em = $this->createMock(EntityManagerInterface::class);
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(null);
        $em->method('getRepository')->willReturn($repository);
        $em->expects($this->once())->method('flush');

        $service = new CouponService($em, $this->hierarchyPolicyService);
        $coupon = $service->issueCoupon($employee, $referral, $benefit, 20.00);

        $service->cancelCoupon($coupon);

        $this->assertEquals(Coupon::STATUS_CANCELLED, $coupon->getStatus());
    }

    public function testCancelCouponThrowsExceptionIfNotActive(): void
    {
        $employee = $this->createEmployee(3);
        $referral = $this->createReferral($employee);
        $benefit = $this->createBenefit(3, '25.00');

        $this->configureRepositoryToReturnNull();

        $coupon = $this->service->issueCoupon($employee, $referral, $benefit, 20.00);
        $coupon->setStatus(Coupon::STATUS_USED);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('no está activo');

        $this->service->cancelCoupon($coupon);
    }

    private function configureRepositoryToReturnNull(): void
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(null);
        $this->entityManager->method('getRepository')->willReturn($repository);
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

    private function createBenefit(int $minHierarchyLevelRequired, string $maxValue): Benefit
    {
        $benefit = new Benefit();
        $benefit->setName('Test Benefit');
        $benefit->setType(Benefit::TYPE_PERCENTAGE);
        $benefit->setValue('10.00');
        $benefit->setMaxValue($maxValue);
        $benefit->setMinHierarchyLevelRequired($minHierarchyLevelRequired);
        $benefit->setActive(true);
        $benefit->setOrganization($this->createOrganization());

        return $benefit;
    }

    private function createReferral(Employee $employee): Referral
    {
        $referral = new Referral();
        $referral->setReferredBy($employee);
        $referral->setOrganization($this->createOrganization());
        $referral->setCustomerName('Test Customer');
        $referral->setCustomerEmail('customer@example.com');
        $referral->setStatus(Referral::STATUS_PENDING);

        return $referral;
    }

    private function createOrganization(): Organization
    {
        $organization = new Organization();
        $organization->setName('Test Organization');
        $organization->setActive(true);

        return $organization;
    }
}