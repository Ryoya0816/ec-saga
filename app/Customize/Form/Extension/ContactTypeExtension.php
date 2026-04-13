<?php

namespace Customize\Form\Extension;

use Eccube\Form\Type\Front\ContactType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

class ContactTypeExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        yield ContactType::class;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('contact_type', ChoiceType::class, [
                'label' => 'お問い合わせ種別',
                'required' => true,
                'choices' => [
                    '商品について' => 'product',
                    '配送について' => 'shipping',
                    '返品・交換について' => 'return',
                    'ギフト・のしについて' => 'gift',
                    'その他' => 'other',
                ],
                'placeholder' => '選択してください',
                'constraints' => [
                    new Assert\NotBlank(),
                ],
                'mapped' => false,
                'eccube_form_options' => [
                    'auto_render' => false,
                ],
            ])
            ->add('order_number', TextType::class, [
                'label' => 'ご注文番号',
                'required' => false,
                'attr' => [
                    'placeholder' => '例）1000000001',
                ],
                'constraints' => [
                    new Assert\Length(['max' => 20]),
                    new Assert\Regex([
                        'pattern' => '/^[0-9a-zA-Z\-]*$/',
                        'message' => '半角英数字とハイフンのみ入力できます。',
                    ]),
                ],
                'mapped' => false,
                'eccube_form_options' => [
                    'auto_render' => false,
                ],
            ]);
    }
}
