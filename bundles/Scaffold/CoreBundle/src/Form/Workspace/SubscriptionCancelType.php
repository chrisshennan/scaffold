<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Form\Workspace;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;

class SubscriptionCancelType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('reason', TextareaType::class, [
                'required' => false,
                'mapped' => false,
                'label' => 'Reason for cancelling (optional)',
            ])
        ;
    }
}
