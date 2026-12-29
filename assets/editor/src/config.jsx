import { dynamicBlocks } from './blocks/dynamic';
import { grid } from './blocks/grid';
import { heading } from './blocks/heading';
import { image } from './blocks/image';
import { sectionBlocks } from './blocks/sections';
import { spacer } from './blocks/spacer';
import { staticBlocks } from './blocks/static';
import { textBlock } from './blocks/textBlock';
import { translator } from './i18n';

const CATEGORIES = [
  ['content', 'Content', ['Heading', 'TextBlock', 'Image', 'Video', 'Button', 'Hero', 'SectionIntro', 'NumberedSection', 'NameColumns', 'Faq', 'DataTable', 'Downloads', 'SharedBlock']],
  ['layout', 'Layout', ['Grid', 'Spacer']],
  ['products', 'Products', ['ProductGrid', 'FeaturedProduct', 'CategoryTiles', 'ProductTable', 'Comparison', 'ShoppableImage']],
  ['trust', 'Trust and marketing', ['Reassurance', 'Logos', 'PromoBanner']],
];

/**
 * @param {Record<string, object>} extraBlocks blocks added by the shop (same shape as a Puck component)
 * @param {object} [env] addresses and tokens of the admin screens; without it, nothing is fetched
 */
export const buildConfig = (locale, extraBlocks = {}, env = undefined) => {
  const t = translator(locale);

  return {
    categories: {
      ...Object.fromEntries(CATEGORIES.map(([key, title, components]) => [key, { title: t(title), components }])),
      other: { title: t('Other') },
    },
    root: {
      fields: {},
      // Same wrapper as templates/shop/page/content.html.twig
      render: ({ children }) => <div className="container py-3">{children}</div>,
    },
    components: {
      Heading: heading(t, env),
      TextBlock: textBlock(t, env),
      Image: image(t, env),
      Grid: grid(t),
      Spacer: spacer(t),
      ...staticBlocks(t, env),
      ...sectionBlocks(t, env),
      ...dynamicBlocks(t, env),
      ...extraBlocks,
    },
  };
};
