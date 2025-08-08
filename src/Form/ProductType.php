<?php

namespace App\Form;

use App\Entity\Product;
use App\Entity\Category;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du produit',
                'attr' => ['placeholder' => 'Nom du produit']
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 5, 'placeholder' => 'Description du produit']
            ])
            ->add('price', NumberType::class, [
                'label' => 'Prix',
                'scale' => 2,
                'attr' => ['placeholder' => 'Prix en dinars']
            ])
            ->add('promotionalPrice', NumberType::class, [
                'label' => 'Prix promotionnel',
                'required' => false,
                'scale' => 2,
                'attr' => ['placeholder' => 'Prix promotionnel en dinars']
            ])
            ->add('promotionStartDate', DateTimeType::class, [
                'label' => 'Début de la promotion',
                'required' => false,
                'widget' => 'single_text',
                'html5' => true
            ])
            ->add('promotionEndDate', DateTimeType::class, [
                'label' => 'Fin de la promotion',
                'required' => false,
                'widget' => 'single_text',
                'html5' => true
            ])
            ->add('stock', NumberType::class, [
                'label' => 'Stock',
                'scale' => 0,
                'attr' => ['placeholder' => 'Quantité en stock']
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
                'placeholder' => 'Choisir une catégorie'
            ])
            ->add('sku', TextType::class, [
                'label' => 'SKU',
                'attr' => ['placeholder' => 'Référence unique du produit']
            ])
            ->add('weight', NumberType::class, [
                'label' => 'Poids (kg)',
                'scale' => 2,
                'attr' => ['placeholder' => 'Poids en kilogrammes']
            ])
            ->add('dimensions', TextType::class, [
                'label' => 'Dimensions',
                'attr' => ['placeholder' => 'Format : L x l x H cm']
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Image du produit',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp'
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader une image valide (JPEG, PNG ou WEBP)',
                    ])
                ],
                'attr' => [
                    'class' => 'form-control',
                    'accept' => 'image/jpeg,image/png,image/webp',
                    'data-preview' => 'image-preview'
                ],
                'help' => 'Formats acceptés : JPEG, PNG, WEBP. Taille maximale : 5 Mo'
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Produit actif',
                'required' => false,
                'attr' => ['class' => 'form-check-input'],
                'label_attr' => ['class' => 'form-check-label']
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
