<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/** Changement de mot de passe : l'actuel est toujours demandé. */
class ChangePasswordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('current', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [new UserPassword(message: 'Ce mot de passe est incorrect.')],
            ])
            ->add('new', PasswordType::class, [
                'label' => 'Nouveau mot de passe',
                'help' => '8 caractères au minimum.',
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => [new NotBlank(message: 'Choisissez un mot de passe.'), new Length(min: 8, max: 4096, minMessage: 'Au moins {{ limit }} caractères.')],
            ]);
    }
}
