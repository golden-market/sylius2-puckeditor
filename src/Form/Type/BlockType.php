<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Form\Type;

use Sylius\Bundle\ChannelBundle\Form\Type\ChannelChoiceType;
use Sylius\Bundle\ResourceBundle\Form\EventSubscriber\AddCodeFormSubscriber;
use Sylius\Bundle\ResourceBundle\Form\Type\AbstractResourceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

final class BlockType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->addEventSubscriber(new AddCodeFormSubscriber())
            ->add('name', TextType::class, ['label' => 'sylius.ui.name', 'empty_data' => ''])
            ->add('enabled', CheckboxType::class, ['label' => 'sylius.ui.enabled', 'required' => false])
            ->add('channels', ChannelChoiceType::class, ['label' => 'sylius.ui.channels', 'multiple' => true, 'expanded' => true, 'required' => false, 'by_reference' => false]);
    }

    public function getBlockPrefix(): string
    {
        return 'golden_market_puck_block';
    }
}
