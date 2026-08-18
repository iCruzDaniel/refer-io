<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Benefit;
use App\Entity\Employee;

class HierarchyPolicyService
{
    /**
     * An Employee can only offer a Benefit whose minimum required hierarchy
     * level is lower than or equal to their own hierarchy level.
     */
    public function canEmployeeOfferBenefit(Employee $employee, Benefit $benefit): bool
    {
        return $benefit->getMinHierarchyLevelRequired() <= $employee->getHierarchyLevel();
    }
}