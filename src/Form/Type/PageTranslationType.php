<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Form\Type;

use Sylius\Bundle\ResourceBundle\Form\Type\AbstractResourceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

final class PageTranslationType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'sylius.ui.name'])
            ->add('slug', TextType::class, ['label' => 'sylius.ui.slug'])
            ->add('metaDescription', TextType::class, ['label' => 'sylius.ui.meta_description', 'required' => false])
            ->add('metaKeywords', TextType::class, ['label' => 'sylius.ui.meta_keywords', 'required' => false]);
    }

    public function getBlockPrefix(): string
    {
        return 'golden_market_puck_page_translation';
    }
}
