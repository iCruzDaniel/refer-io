<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Benefit;
use App\Entity\Coupon;
use App\Entity\Employee;
use App\Entity\Referral;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class CouponControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->entityManager->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->entityManager->getConnection()->isTransactionActive()) {
            $this->entityManager->rollback();
        }
        parent::tearDown();
    }

    private function loginAs(string $email): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Iniciar sesión', [
            '_username' => $email,
            '_password' => 'password123',
        ]);
        $this->client->followRedirect();
    }

    private function getEmployeeByEmail(string $email): ?Employee
    {
        return $this->entityManager->getRepository(Employee::class)->findOneBy(['email' => $email]);
    }

    private function getReferralByReferredBy(Employee $employee): ?Referral
    {
        return $this->entityManager->getRepository(Referral::class)->findOneBy(['referredBy' => $employee]);
    }

    private function getCouponByStatus(string $status): ?Coupon
    {
        return $this->entityManager->getRepository(Coupon::class)->findOneBy(['status' => $status]);
    }

    private function getBenefitByName(string $name): ?Benefit
    {
        return $this->entityManager->getRepository(Benefit::class)->findOneBy(['name' => $name]);
    }

    public function testEmployeeLevel1CannotAccessCouponNewForBenefitRequiringLevel3(): void
    {
        $this->loginAs('juan.perez@referio.demo');

        $employee = $this->getEmployeeByEmail('juan.perez@referio.demo');
        $this->assertNotNull($employee);
        $this->assertEquals(1, $employee->getHierarchyLevel());

        $referral = $this->getReferralByReferredBy($employee);
        $this->assertNotNull($referral);

        $this->client->request('GET', '/coupons/new/' . $referral->getId());

        $this->assertResponseStatusCodeSame(200);

        $this->assertSelectorNotExists('option:contains("Descuento Premium 20%")');
        $this->assertSelectorExists('option:contains("Descuento Bienvenida 10%")');
    }

    public function testEmployeeCannotCancelCoupon(): void
    {
        $this->loginAs('juan.perez@referio.demo');

        $coupon = $this->getCouponByStatus(Coupon::STATUS_ACTIVE);
        $this->assertNotNull($coupon);

        $this->client->request('POST', '/coupons/' . $coupon->getId() . '/cancel');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testManagerCanCancelCoupon(): void
    {
        $this->loginAs('carlos.lopez@referio.demo');

        $coupon = $this->getCouponByStatus(Coupon::STATUS_ACTIVE);
        $this->assertNotNull($coupon);

        $this->client->request('POST', '/coupons/' . $coupon->getId() . '/cancel');

        $this->assertResponseRedirects('/coupons/' . $coupon->getId());
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);

        $cancelled = $this->entityManager->getRepository(Coupon::class)->find($coupon->getId());
        $this->assertNotNull($cancelled);
        $this->assertEquals(Coupon::STATUS_CANCELLED, $cancelled->getStatus());
    }

    public function testAdminCanCancelCoupon(): void
    {
        $this->loginAs('ana.martinez@referio.demo');

        $coupon = $this->getCouponByStatus(Coupon::STATUS_ACTIVE);
        $this->assertNotNull($coupon);

        $this->client->request('POST', '/coupons/' . $coupon->getId() . '/cancel');

        $this->assertResponseRedirects('/coupons/' . $coupon->getId());
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);

        $cancelled = $this->entityManager->getRepository(Coupon::class)->find($coupon->getId());
        $this->assertNotNull($cancelled);
        $this->assertEquals(Coupon::STATUS_CANCELLED, $cancelled->getStatus());
    }

    public function testAccessToEmployeesDeniedForRoleEmployee(): void
    {
        $this->loginAs('juan.perez@referio.demo');

        $this->client->request('GET', '/employees');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAccessToEmployeesAllowedForAdmin(): void
    {
        $this->loginAs('ana.martinez@referio.demo');

        $this->client->request('GET', '/employees/');

        $this->assertResponseStatusCodeSame(200);
    }

    public function testEmployeeCanIssueCouponForAllowedBenefit(): void
    {
        $this->loginAs('juan.perez@referio.demo');

        $employee = $this->getEmployeeByEmail('juan.perez@referio.demo');
        $referral = $this->getReferralByReferredBy($employee);
        $this->assertNotNull($referral);

        $this->client->request('GET', '/coupons/new/' . $referral->getId());
        $this->assertResponseStatusCodeSame(200);

        $benefit = $this->getBenefitByName('Descuento Bienvenida 10%');
        $this->assertNotNull($benefit);

        $form = $this->client->getCrawler()->selectButton('Emitir cupón')->form();
        $form['coupon[benefit]']->select((string) $benefit->getId());
        $form['coupon[discountValueApplied]'] = '10.00';

        $this->client->submit($form);

        $this->assertResponseRedirects();
        $this->client->followRedirect();
        $this->assertResponseStatusCodeSame(200);
        $this->assertSelectorExists('.alert-success');
    }

    public function testEmployeeCannotIssueCouponWithDiscountExceedingMaxValue(): void
    {
        $this->loginAs('carlos.lopez@referio.demo');

        $employee = $this->getEmployeeByEmail('carlos.lopez@referio.demo');
        $this->assertNotNull($employee);

        // Carlos (ROLE_MANAGER) has no own referral in fixtures; ReferralVoter
        // allows managers to edit any referral, so use any existing one.
        $referral = $this->entityManager->getRepository(Referral::class)->findOneBy([]);
        $this->assertNotNull($referral);

        $this->client->request('GET', '/coupons/new/' . $referral->getId());
        $this->assertResponseStatusCodeSame(200);

        $benefit = $this->getBenefitByName('Descuento Premium 20%');
        $this->assertNotNull($benefit);

        $form = $this->client->getCrawler()->selectButton('Emitir cupón')->form();
        $form['coupon[benefit]']->select((string) $benefit->getId());
        $form['coupon[discountValueApplied]'] = '30.00';

        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSelectorExists('.alert-danger');
    }
}