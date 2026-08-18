<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Employee;
use App\Entity\Organization;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class EmployeeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit = $options['is_edit'] ?? false;

        $builder
            ->add('email', EmailType::class, [
                'label' => 'Email',
                'constraints' => [
                    new NotBlank(['message' => 'El email es obligatorio.']),
                    new Email(['message' => 'El email no es válido.']),
                    new Length(['max' => 180]),
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('firstName', TextType::class, [
                'label' => 'Nombre',
                'constraints' => [
                    new NotBlank(['message' => 'El nombre es obligatorio.']),
                    new Length(['max' => 100]),
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('lastName', TextType::class, [
                'label' => 'Apellidos',
                'constraints' => [
                    new NotBlank(['message' => 'Los apellidos son obligatorios.']),
                    new Length(['max' => 100]),
                ],
                'attr' => ['class' => 'form-control'],
            ])
            ->add('hierarchyLevel', ChoiceType::class, [
                'label' => 'Nivel jerárquico',
                'choices' => [
                    'Empleado (1)' => 1,
                    'Supervisor (2)' => 2,
                    'Manager (3)' => 3,
                    'Admin (4)' => 4,
                ],
                'constraints' => [
                    new NotBlank(['message' => 'El nivel jerárquico es obligatorio.']),
                    new Range(['min' => 1, 'max' => 4]),
                ],
                'attr' => ['class' => 'form-select'],
            ])
            ->add('organization', EntityType::class, [
                'label' => 'Organización',
                'class' => Organization::class,
                'choice_label' => 'name',
                'placeholder' => 'Seleccione una organización',
                'constraints' => [
                    new NotBlank(['message' => 'La organización es obligatoria.']),
                ],
                'attr' => ['class' => 'form-select'],
                'query_builder' => function (EntityRepository $er) {
                    return $er->createQueryBuilder('o')
                        ->where('o.active = true')
                        ->orderBy('o.name', 'ASC');
                },
            ])
            ->add('active', CheckboxType::class, [
                'label' => 'Activo',
                'required' => false,
                'attr' => ['class' => 'form-check-input'],
            ]);

        if (!$isEdit) {
            $builder->add('password', PasswordType::class, [
                'label' => 'Contraseña',
                'constraints' => [
                    new NotBlank(['message' => 'La contraseña es obligatoria.']),
                    new Length(['min' => 6]),
                ],
                'attr' => ['class' => 'form-control'],
            ]);
        } else {
            $builder->add('password', PasswordType::class, [
                'label' => 'Nueva contraseña (dejar en blanco para no cambiar)',
                'required' => false,
                'constraints' => [
                    new Length(['min' => 6]),
                ],
                'attr' => ['class' => 'form-control'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Employee::class,
            'is_edit' => false,
        ]);
    }
}