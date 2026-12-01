<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Form\User;

use Scaffold\CoreBundle\Entity\AbstractUser;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;

class MyAccountFormType extends AbstractType
{
    /**
     * @param class-string<AbstractUser> $userClass
     */
    public function __construct(private readonly string $userClass)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', null, [
                'constraints' => [
                    new NotBlank(message: 'Please enter your first name'),
                ],
            ])
            ->add('surname', null, [
                'constraints' => [
                    new NotBlank(message: 'Please enter your surname'),
                ],
            ])
            ->add('email', EmailType::class, [
                'mapped' => false,
                'constraints' => [
                    new NotBlank(message: 'Please enter your email address'),
                ],
            ])
            ->add('saveAccount', SubmitType::class, [
                'label' => 'Save changes',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => $this->userClass,
        ]);
    }
}
