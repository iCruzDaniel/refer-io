<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Employee;
use App\Entity\Organization;
use App\Form\EmployeeType;
use App\Service\EmployeeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/employees')]
#[IsGranted('ROLE_ADMIN')]
class EmployeeController extends AbstractController
{
    public function __construct(
        private readonly EmployeeService $employeeService,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/', name: 'app_employee_index', methods: ['GET'])]
    public function index(): Response
    {
        $employees = $this->entityManager->getRepository(Employee::class)->findAll();

        return $this->render('employee/index.html.twig', [
            'employees' => $employees,
        ]);
    }

    #[Route('/new', name: 'app_employee_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $employee = new Employee();
        $form = $this->createForm(EmployeeType::class, $employee);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Employee $employee */
            $employee = $form->getData();
            $this->employeeService->create([
                'email' => $employee->getEmail(),
                'firstName' => $employee->getFirstName(),
                'lastName' => $employee->getLastName(),
                'hierarchyLevel' => $employee->getHierarchyLevel(),
                'organization' => $employee->getOrganization(),
                'active' => $employee->isActive(),
                'roles' => $employee->getRoles(),
                'password' => $form->get('password')->getData(),
            ]);
            $this->addFlash('success', 'Empleado creado correctamente.');

            return $this->redirectToRoute('app_employee_index');
        }

        return $this->render('employee/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_employee_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Employee $employee): Response
    {
        $form = $this->createForm(EmployeeType::class, $employee);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->employeeService->update($employee, [
                'email' => $employee->getEmail(),
                'firstName' => $employee->getFirstName(),
                'lastName' => $employee->getLastName(),
                'hierarchyLevel' => $employee->getHierarchyLevel(),
                'organization' => $employee->getOrganization(),
                'active' => $employee->isActive(),
                'roles' => $employee->getRoles(),
                'password' => $form->get('password')->getData(),
            ]);
            $this->addFlash('success', 'Empleado actualizado correctamente.');

            return $this->redirectToRoute('app_employee_index');
        }

        return $this->render('employee/edit.html.twig', [
            'employee' => $employee,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/deactivate', name: 'app_employee_deactivate', methods: ['POST'])]
    public function deactivate(Employee $employee): Response
    {
        $this->employeeService->toggleActive($employee);
        $status = $employee->isActive() ? 'activado' : 'desactivado';
        $this->addFlash('success', "Empleado {$status} correctamente.");

        return $this->redirectToRoute('app_employee_index');
    }
}