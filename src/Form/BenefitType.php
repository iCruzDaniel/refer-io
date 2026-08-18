<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Benefit;
use App\Entity\Organization;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Range;

class BenefitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nombre',
                'constraints' => [
                    new NotBlank(['message' => 'El nombre es obligatorio.']),
                    new Length(['max' => 255]),
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Descripción',
                'required' => false,
                'attr' => ['class' => 'form-control', 'rows' => 3],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Tipo',
                'choices' => [
                    'Porcentaje' => Benefit::TYPE_PERCENTAGE,
                    'Importe fijo' => Benefit::TYPE_FIXED_AMOUNT,
                ],
                'constraints' => [
                    new NotBlank(['message' => 'El tipo es obligatorio.']),
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('value', NumberType::class, [
                'label' => 'Valor (porcentaje o importe)',
                'scale' => 2,
                'constraints' => [
                    new NotBlank(['message' => 'El valor es obligatorio.']),
                    new Positive(['message' => 'El valor debe ser positivo.']),
                ],
                'attr' => ['class' => 'form-control', 'step' => '0.01', 'min' => '0.01'],
            ])
            ->add('maxValue', NumberType::class, [
                'label' => 'Valor máximo permitido',
                'scale' => 2,
                'constraints' => [
                    new NotBlank(['message' => 'El valor máximo es obligatorio.']),
                    new Positive(['message' => 'El valor máximo debe ser positivo.']),
                ],
                'attr' => ['class' => 'form-control', 'step' => '0.01', 'min' => '0.01'],
            ])
            ->add('minHierarchyLevelRequired', ChoiceType::class, [
                'label' => 'Nivel jerárquico mínimo requerido',
                'choices' => [
                    'Empleado (1)' => 1,
                    'Supervisor (2)' => 2,
                    'Manager (3)' => 3,
                    'Admin (4)' => 4,
                ],
                'constraints' => [
                    new NotBlank(['message' => 'El nivel mínimo es obligatorio.']),
                    new Range(['min' => 1, 'max' => 4]),
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('validFrom', DateTimeType::class, [
                'label' => 'Válido desde',
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'html5' => true,
            ])
            ->add('validTo', DateTimeType::class, [
                'label' => 'Válido hasta',
                'required' => false,
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
                'html5' => true,
            ])
            ->add('active', CheckboxType::class, [
                'label' => 'Activo',
                'required' => false,
                'attr' => ['class' => 'form-check-input'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Benefit::class,
        ]);
    }
}