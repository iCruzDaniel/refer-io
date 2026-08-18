<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Benefit;
use App\Entity\Coupon;
use App\Entity\Employee;
use App\Entity\Organization;
use App\Entity\Referral;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('es_ES');

        // Create Organization
        $organization = new Organization();
        $organization->setName('ReferIO Demo S.A.');
        $organization->setTaxId('B12345678');
        $organization->setActive(true);
        $manager->persist($organization);

        // Create Employees with different hierarchy levels
        $employees = [];
        $rolesByLevel = [
            1 => ['ROLE_EMPLOYEE'],
            2 => ['ROLE_SUPERVISOR'],
            3 => ['ROLE_MANAGER'],
            4 => ['ROLE_ADMIN'],
        ];

        $employeeData = [
            ['Juan', 'Pérez', 'juan.perez@referio.demo', 1],
            ['María', 'García', 'maria.garcia@referio.demo', 2],
            ['Carlos', 'López', 'carlos.lopez@referio.demo', 3],
            ['Ana', 'Martínez', 'ana.martinez@referio.demo', 4],
        ];

        foreach ($employeeData as [$firstName, $lastName, $email, $level]) {
            $employee = new Employee();
            $employee->setEmail($email);
            $employee->setFirstName($firstName);
            $employee->setLastName($lastName);
            $employee->setRoles($rolesByLevel[$level]);
            $employee->setHierarchyLevel($level);
            $employee->setActive(true);
            $employee->setOrganization($organization);
            $employee->setPassword($this->passwordHasher->hashPassword($employee, 'password123'));
            $manager->persist($employee);
            $employees[$level] = $employee;
        }

        // Create Benefits
        $benefits = [];

        // Benefit 1: Percentage discount (10%), max 15%, requires level 1
        $benefit1 = new Benefit();
        $benefit1->setName('Descuento Bienvenida 10%');
        $benefit1->setDescription('Descuento del 10% para nuevos clientes referidos. Máximo 15% de descuento.');
        $benefit1->setType(Benefit::TYPE_PERCENTAGE);
        $benefit1->setValue('10.00');
        $benefit1->setMaxValue('15.00');
        $benefit1->setMinHierarchyLevelRequired(1);
        $benefit1->setActive(true);
        $benefit1->setOrganization($organization);
        $manager->persist($benefit1);
        $benefits[] = $benefit1;

        // Benefit 2: Fixed amount discount (50€), max 100€, requires level 2
        $benefit2 = new Benefit();
        $benefit2->setName('Descuento Fidelidad 50€');
        $benefit2->setDescription('Descuento fijo de 50€ para clientes recurrentes. Tope máximo 100€.');
        $benefit2->setType(Benefit::TYPE_FIXED_AMOUNT);
        $benefit2->setValue('50.00');
        $benefit2->setMaxValue('100.00');
        $benefit2->setMinHierarchyLevelRequired(2);
        $benefit2->setActive(true);
        $benefit2->setOrganization($organization);
        $manager->persist($benefit2);
        $benefits[] = $benefit2;

        // Benefit 3: Percentage discount (20%), max 25%, requires level 3
        $benefit3 = new Benefit();
        $benefit3->setName('Descuento Premium 20%');
        $benefit3->setDescription('Descuento premium del 20% para clientes VIP. Tope máximo 25%.');
        $benefit3->setType(Benefit::TYPE_PERCENTAGE);
        $benefit3->setValue('20.00');
        $benefit3->setMaxValue('25.00');
        $benefit3->setMinHierarchyLevelRequired(3);
        $benefit3->setActive(true);
        $benefit3->setOrganization($organization);
        $manager->persist($benefit3);
        $benefits[] = $benefit3;

        $manager->flush();

        // Create Referrals
        $referrals = [];

        $referral1 = new Referral();
        $referral1->setReferredBy($employees[1]); // Employee level 1
        $referral1->setOrganization($organization);
        $referral1->setCustomerName($faker->name());
        $referral1->setCustomerEmail($faker->unique()->safeEmail());
        $referral1->setCustomerPhone($faker->phoneNumber());
        $referral1->setStatus(Referral::STATUS_PENDING);
        $referral1->setNotes('Cliente interesado en plan premium');
        $manager->persist($referral1);
        $referrals[] = $referral1;

        $referral2 = new Referral();
        $referral2->setReferredBy($employees[2]); // Employee level 2
        $referral2->setOrganization($organization);
        $referral2->setCustomerName($faker->name());
        $referral2->setCustomerEmail($faker->unique()->safeEmail());
        $referral2->setCustomerPhone($faker->phoneNumber());
        $referral2->setStatus(Referral::STATUS_CONTACTED);
        $referral2->setNotes('Contactado por teléfono, muestra interés');
        $manager->persist($referral2);
        $referrals[] = $referral2;

        $manager->flush();

        // Create Coupons
        // Coupon 1: From referral1, using benefit1 (level 1), issued by employee level 1
        $coupon1 = new Coupon();
        $coupon1->setCode('RFIO-' . strtoupper($faker->unique()->bothify('??####??')));
        $coupon1->setReferral($referral1);
        $coupon1->setBenefit($benefit1);
        $coupon1->setIssuedBy($employees[1]);
        $coupon1->setDiscountValueApplied('10.00'); // Within benefit1 maxValue (15.00)
        $coupon1->setStatus(Coupon::STATUS_ACTIVE);
        $coupon1->setExpiresAt((new \DateTime())->modify('+30 days'));
        $manager->persist($coupon1);

        // Coupon 2: From referral2, using benefit2 (level 2), issued by employee level 2
        $coupon2 = new Coupon();
        $coupon2->setCode('RFIO-' . strtoupper($faker->unique()->bothify('??####??')));
        $coupon2->setReferral($referral2);
        $coupon2->setBenefit($benefit2);
        $coupon2->setIssuedBy($employees[2]);
        $coupon2->setDiscountValueApplied('50.00'); // Within benefit2 maxValue (100.00)
        $coupon2->setStatus(Coupon::STATUS_ACTIVE);
        $coupon2->setExpiresAt((new \DateTime())->modify('+60 days'));
        $manager->persist($coupon2);

        $manager->flush();
    }
}