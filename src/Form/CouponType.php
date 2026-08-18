<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Benefit;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;

class CouponType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('benefit', EntityType::class, [
                'label' => 'Beneficio',
                'class' => Benefit::class,
                'choice_label' => 'name',
                'choices' => $options['available_benefits'],
                'placeholder' => 'Seleccione un beneficio',
                'constraints' => [
                    new NotBlank(['message' => 'Debe seleccionar un beneficio.']),
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('discountValueApplied', NumberType::class, [
                'label' => 'Valor de descuento aplicado',
                'scale' => 2,
                'constraints' => [
                    new NotBlank(['message' => 'El valor de descuento es obligatorio.']),
                    new Positive(['message' => 'El valor debe ser positivo.']),
                ],
                'attr' => ['class' => 'form-control', 'step' => '0.01', 'min' => '0.01'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'available_benefits' => [],
        ]);
    }
}