<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Benefit;
use App\Entity\Employee;
use App\Entity\Organization;
use App\Form\BenefitType;
use App\Service\BenefitService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/benefits')]
class BenefitController extends AbstractController
{
    public function __construct(
        private readonly BenefitService $benefitService,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/', name: 'app_benefit_index', methods: ['GET'])]
    #[IsGranted('ROLE_EMPLOYEE')]
    public function index(): Response
    {
        $benefits = $this->entityManager->getRepository(Benefit::class)->findAll();

        return $this->render('benefit/index.html.twig', [
            'benefits' => $benefits,
        ]);
    }

    #[Route('/new', name: 'app_benefit_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_MANAGER')]
    public function new(Request $request): Response
    {
        $benefit = new Benefit();
        $form = $this->createForm(BenefitType::class, $benefit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->getUser();
            if (!$user instanceof Employee) {
                throw $this->createAccessDeniedException();
            }

            /** @var Benefit $benefit */
            $benefit = $form->getData();
            $this->benefitService->create([
                'name' => $benefit->getName(),
                'description' => $benefit->getDescription(),
                'type' => $benefit->getType(),
                'value' => $benefit->getValue(),
                'maxValue' => $benefit->getMaxValue(),
                'minHierarchyLevelRequired' => $benefit->getMinHierarchyLevelRequired(),
                'validFrom' => $benefit->getValidFrom(),
                'validTo' => $benefit->getValidTo(),
                'active' => $benefit->isActive(),
                'organization' => $user->getOrganization(),
            ]);
            $this->addFlash('success', 'Beneficio creado correctamente.');

            return $this->redirectToRoute('app_benefit_index');
        }

        return $this->render('benefit/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_benefit_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_MANAGER')]
    public function edit(Request $request, Benefit $benefit): Response
    {
        $form = $this->createForm(BenefitType::class, $benefit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->benefitService->update($benefit, [
                'name' => $benefit->getName(),
                'description' => $benefit->getDescription(),
                'type' => $benefit->getType(),
                'value' => $benefit->getValue(),
                'maxValue' => $benefit->getMaxValue(),
                'minHierarchyLevelRequired' => $benefit->getMinHierarchyLevelRequired(),
                'validFrom' => $benefit->getValidFrom(),
                'validTo' => $benefit->getValidTo(),
                'active' => $benefit->isActive(),
            ]);
            $this->addFlash('success', 'Beneficio actualizado correctamente.');

            return $this->redirectToRoute('app_benefit_index');
        }

        return $this->render('benefit/edit.html.twig', [
            'benefit' => $benefit,
            'form' => $form,
        ]);
    }
}