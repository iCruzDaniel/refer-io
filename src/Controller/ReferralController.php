<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Employee;
use App\Entity\Referral;
use App\Form\ReferralType;
use App\Service\ReferralService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/referrals')]
#[IsGranted('ROLE_EMPLOYEE')]
class ReferralController extends AbstractController
{
    public function __construct(
        private readonly ReferralService $referralService,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/', name: 'app_referral_index', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        $repository = $this->entityManager->getRepository(Referral::class);

        if ($this->isGranted('ROLE_MANAGER') || $this->isGranted('ROLE_ADMIN')) {
            $referrals = $repository->findAll();
        } else {
            $referrals = $repository->findBy(['referredBy' => $user]);
        }

        return $this->render('referral/index.html.twig', [
            'referrals' => $referrals,
        ]);
    }

    #[Route('/new', name: 'app_referral_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $referral = new Referral();
        $form = $this->createForm(ReferralType::class, $referral);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->getUser();
            if (!$user instanceof Employee) {
                throw $this->createAccessDeniedException();
            }

            /** @var Referral $referral */
            $referral = $form->getData();
            $this->referralService->create($user, [
                'customerName' => $referral->getCustomerName(),
                'customerEmail' => $referral->getCustomerEmail(),
                'customerPhone' => $referral->getCustomerPhone(),
                'notes' => $referral->getNotes(),
            ]);
            $this->addFlash('success', 'Referido creado correctamente.');

            return $this->redirectToRoute('app_referral_index');
        }

        return $this->render('referral/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_referral_show', methods: ['GET'])]
    public function show(Referral $referral): Response
    {
        $this->denyAccessUnlessGranted('CAN_EDIT', $referral);

        return $this->render('referral/show.html.twig', [
            'referral' => $referral,
        ]);
    }

    #[Route('/{id}/contacted', name: 'app_referral_contacted', methods: ['POST'])]
    public function contacted(Referral $referral): Response
    {
        $this->denyAccessUnlessGranted('CAN_EDIT', $referral);

        try {
            $this->referralService->changeStatus($referral, Referral::STATUS_CONTACTED);
            $this->addFlash('success', 'Referido marcado como contactado.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_referral_show', ['id' => $referral->getId()]);
    }

    #[Route('/{id}/converted', name: 'app_referral_converted', methods: ['POST'])]
    public function converted(Referral $referral): Response
    {
        $this->denyAccessUnlessGranted('CAN_EDIT', $referral);

        try {
            $this->referralService->changeStatus($referral, Referral::STATUS_CONVERTED);
            $this->addFlash('success', 'Referido marcado como convertido.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_referral_show', ['id' => $referral->getId()]);
    }

    #[Route('/{id}/rejected', name: 'app_referral_rejected', methods: ['POST'])]
    public function rejected(Referral $referral): Response
    {
        $this->denyAccessUnlessGranted('CAN_EDIT', $referral);

        try {
            $this->referralService->changeStatus($referral, Referral::STATUS_REJECTED);
            $this->addFlash('success', 'Referido marcado como rechazado.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_referral_show', ['id' => $referral->getId()]);
    }
}