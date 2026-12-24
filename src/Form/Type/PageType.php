<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Form\Type;

use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\PageRepository;
use Sylius\Bundle\ChannelBundle\Form\Type\ChannelChoiceType;
use Sylius\Bundle\ResourceBundle\Form\EventSubscriber\AddCodeFormSubscriber;
use Sylius\Bundle\ResourceBundle\Form\Type\AbstractResourceType;
use Sylius\Bundle\ResourceBundle\Form\Type\ResourceTranslationsType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

final class PageType extends AbstractResourceType
{
    /**
     * @param class-string  $dataClass
     * @param list<string> $validationGroups
     */
    public function __construct(
        string $dataClass,
        array $validationGroups,
        private readonly PageRepository $pageRepository,
    ) {
        parent::__construct($dataClass, $validationGroups);
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->addEventSubscriber(new AddCodeFormSubscriber())
            ->add('enabled', CheckboxType::class, ['label' => 'sylius.ui.enabled', 'required' => false])
            ->add('position', IntegerType::class, ['label' => 'sylius.ui.position', 'required' => false, 'empty_data' => '0'])
            ->add('channels', ChannelChoiceType::class, ['label' => 'sylius.ui.channels', 'multiple' => true, 'expanded' => true, 'required' => false])
            ->add('translations', ResourceTranslationsType::class, ['entry_type' => PageTranslationType::class, 'label' => 'sylius.ui.translations'])
            ->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
                $page = $event->getData();
                $event->getForm()->add('parent', ChoiceType::class, [
                    'label' => 'golden_market_puck_editor.ui.parent_page',
                    'required' => false,
                    'placeholder' => 'golden_market_puck_editor.ui.no_parent',
                    'choices' => $this->parentChoices($page instanceof PageInterface ? $page : null),
                    'choice_label' => static fn (PageInterface $parent): string => self::path($parent),
                    'choice_value' => static fn (?PageInterface $parent): string => (string) $parent?->getId(),
                    'choice_translation_domain' => false,
                ]);
            });
    }

    public function getBlockPrefix(): string
    {
        return 'golden_market_puck_page';
    }

    /** @return list<PageInterface> every page but the edited one and those under it */
    private function parentChoices(?PageInterface $page): array
    {
        $choices = array_values(array_filter(
            $this->pageRepository->findAllOrdered(),
            static fn (PageInterface $candidate): bool => null === $page || null === $page->getId() ||
                ($candidate !== $page && !in_array($page, $candidate->getAncestors(), true)),
        ));
        usort($choices, static fn (PageInterface $a, PageInterface $b): int => strnatcasecmp(self::path($a), self::path($b)));

        return $choices;
    }

    private static function path(PageInterface $page): string
    {
        return implode(' / ', array_map(
            static fn (PageInterface $step): string => (string) ($step->getName() ?? $step->getCode()),
            [...$page->getAncestors(), $page],
        ));
    }
}
