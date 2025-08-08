<?php

namespace App\Form;

use App\Entity\Coupon;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CouponType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('code', TextType::class, [
                'label' => 'Code du coupon'
            ])
            ->add('description', TextType::class, [
                'label' => 'Description',
                'required' => false
            ])
            ->add('discountType', ChoiceType::class, [
                'label' => 'Type de réduction',
                'choices' => [
                    'Pourcentage' => 'percentage',
                    'Montant fixe' => 'fixed'
                ]
            ])
            ->add('discount', NumberType::class, [
                'label' => 'Montant de la réduction'
            ])
            ->add('minimumPurchase', NumberType::class, [
                'label' => 'Montant minimum d\'achat',
                'required' => false
            ])
            ->add('validFrom', DateType::class, [
                'label' => 'Valide à partir du',
                'widget' => 'single_text'
            ])
            ->add('validUntil', DateType::class, [
                'label' => 'Valide jusqu\'au',
                'widget' => 'single_text'
            ])
            ->add('isActive', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Actif' => true,
                    'Inactif' => false
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Coupon::class,
        ]);
    }
}
