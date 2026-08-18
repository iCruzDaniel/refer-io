<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Coupon;
use App\Entity\Employee;
use App\Entity\Referral;
use App\Form\CouponType;
use App\Security\Voter\CouponVoter;
use App\Security\Voter\ReferralVoter;
use App\Service\BenefitService;
use App\Service\CouponService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\NotBlank;

#[Route('/coupons')]
#[IsGranted('ROLE_EMPLOYEE')]
class CouponController extends AbstractController
{
    public function __construct(
        private readonly CouponService $couponService,
        private readonly BenefitService $benefitService,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/new/{referralId}', name: 'app_coupon_new', methods: ['GET', 'POST'])]
    public function new(Request $request, int $referralId): Response
    {
        $referral = $this->entityManager->getRepository(Referral::class)->find($referralId);
        if (!$referral instanceof Referral) {
            throw $this->createNotFoundException('Referido no encontrado.');
        }

        $this->denyAccessUnlessGranted(ReferralVoter::CAN_EDIT, $referral);

        $user = $this->getUser();
        if (!$user instanceof Employee) {
            throw $this->createAccessDeniedException();
        }

        $availableBenefits = $this->benefitService->getAvailableForEmployee($user);

        $form = $this->createForm(CouponType::class, null, [
            'available_benefits' => $availableBenefits,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $benefit = $form->get('benefit')->getData();
            $discountValue = (float) $form->get('discountValueApplied')->getData();

            try {
                $coupon = $this->couponService->issueCoupon($user, $referral, $benefit, $discountValue);
                $this->entityManager->persist($coupon);
                $this->entityManager->flush();
                $this->addFlash('success', 'Cupón emitido correctamente.');

                return $this->redirectToRoute('app_coupon_show', ['id' => $coupon->getId()]);
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('coupon/new.html.twig', [
            'form' => $form,
            'referral' => $referral,
            'availableBenefits' => $availableBenefits,
        ]);
    }

    #[Route('/validate', name: 'app_coupon_validate', methods: ['GET', 'POST'])]
    public function validateForm(Request $request): Response
    {
        $coupon = null;

        $form = $this->createFormBuilder()
            ->add('code', TextType::class, [
                'label' => 'Código del cupón',
                'constraints' => [
                    new NotBlank(['message' => 'Introduzca un código de cupón.']),
                ],
                'attr' => ['class' => 'form-control', 'placeholder' => 'RFIO-XXXXXXXX'],
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $code = trim((string) $form->get('code')->getData());
            $coupon = $this->entityManager->getRepository(Coupon::class)->findOneBy(['code' => $code]);

            if (!$coupon instanceof Coupon) {
                $this->addFlash('danger', 'No se encontró ningún cupón con ese código.');
            }
        }

        return $this->render('coupon/validate.html.twig', [
            'form' => $form,
            'coupon' => $coupon,
        ]);
    }

    #[Route('/{id}', name: 'app_coupon_show', methods: ['GET'])]
    public function show(Coupon $coupon): Response
    {
        return $this->render('coupon/show.html.twig', [
            'coupon' => $coupon,
        ]);
    }

    #[Route('/{id}/redeem', name: 'app_coupon_redeem', methods: ['POST'])]
    public function redeem(Coupon $coupon): Response
    {
        $this->denyAccessUnlessGranted(CouponVoter::CAN_REDEEM, $coupon);

        $user = $this->getUser();
        if (!$user instanceof Employee) {
            throw $this->createAccessDeniedException();
        }

        try {
            $this->couponService->redeemCoupon($coupon, $user->getEmail());
            $this->addFlash('success', 'Cupón canjeado correctamente.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_coupon_show', ['id' => $coupon->getId()]);
    }

    #[Route('/{id}/cancel', name: 'app_coupon_cancel', methods: ['POST'])]
    public function cancel(Coupon $coupon): Response
    {
        $this->denyAccessUnlessGranted(CouponVoter::CAN_CANCEL, $coupon);

        try {
            $this->couponService->cancelCoupon($coupon);
            $this->addFlash('success', 'Cupón cancelado correctamente.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_coupon_show', ['id' => $coupon->getId()]);
    }
}