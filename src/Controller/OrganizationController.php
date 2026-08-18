<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Organization;
use App\Form\OrganizationType;
use App\Service\OrganizationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/organizations')]
#[IsGranted('ROLE_ADMIN')]
class OrganizationController extends AbstractController
{
    public function __construct(
        private readonly OrganizationService $organizationService,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/', name: 'app_organization_index', methods: ['GET'])]
    public function index(): Response
    {
        $organizations = $this->entityManager->getRepository(Organization::class)->findAll();

        return $this->render('organization/index.html.twig', [
            'organizations' => $organizations,
        ]);
    }

    #[Route('/new', name: 'app_organization_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $organization = new Organization();
        $form = $this->createForm(OrganizationType::class, $organization);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Organization $organization */
            $organization = $form->getData();
            $this->organizationService->create([
                'name' => $organization->getName(),
                'taxId' => $organization->getTaxId(),
                'active' => $organization->isActive(),
            ]);
            $this->addFlash('success', 'Organización creada correctamente.');

            return $this->redirectToRoute('app_organization_index');
        }

        return $this->render('organization/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_organization_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Organization $organization): Response
    {
        $form = $this->createForm(OrganizationType::class, $organization);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->organizationService->update($organization, [
                'name' => $organization->getName(),
                'taxId' => $organization->getTaxId(),
                'active' => $organization->isActive(),
            ]);
            $this->addFlash('success', 'Organización actualizada correctamente.');

            return $this->redirectToRoute('app_organization_index');
        }

        return $this->render('organization/edit.html.twig', [
            'organization' => $organization,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/deactivate', name: 'app_organization_deactivate', methods: ['POST'])]
    public function deactivate(Organization $organization): Response
    {
        $this->organizationService->toggleActive($organization);
        $status = $organization->isActive() ? 'activada' : 'desactivada';
        $this->addFlash('success', "Organización {$status} correctamente.");

        return $this->redirectToRoute('app_organization_index');
    }
}