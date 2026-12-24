<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Music;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MusicType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('url', UrlType::class, [
                'label' => 'Lien',
                'default_protocol' => 'https',
                'help' => 'Un lien YouTube ou un fichier audio (mp3, ogg, m4a, wav) se lit directement dans YouMusic.',
                'attr' => ['placeholder' => 'https://www.youtube.com/watch?v='],
            ])
            ->add('name', TextType::class, [
                'label' => 'Titre',
                'attr' => ['placeholder' => 'Ex : Bohemian Rhapsody'],
            ])
            ->add('auteur', TextType::class, [
                'label' => 'Artiste',
                'required' => false,
                'attr' => ['placeholder' => 'Ex : Queen'],
            ])
            ->add('cover', UrlType::class, [
                'label' => 'Image',
                'required' => false,
                'default_protocol' => 'https',
                'help' => "Facultatif. Sans image, la vignette YouTube est utilisée.",
                'attr' => ['placeholder' => 'https://…'],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Category::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Aucune',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Music::class,
        ]);
    }
}
