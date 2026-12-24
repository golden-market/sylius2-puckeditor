import { grid } from './blocks/grid';
import { heading } from './blocks/heading';
import { image } from './blocks/image';
import { spacer } from './blocks/spacer';
import { textBlock } from './blocks/textBlock';
import { translator } from './i18n';

/**
 * @param {Record<string, object>} extraBlocks blocks added by the shop (same shape as a Puck component)
 * @param {{url: string, token: string}} [media] the image library; without it, images are typed as addresses
 */
export const buildConfig = (locale, extraBlocks = {}, media = undefined) => {
  const t = translator(locale);

  return {
    root: {
      fields: {},
      // Same wrapper as templates/shop/page/content.html.twig
      render: ({ children }) => <div className="container py-3">{children}</div>,
    },
    components: {
      Heading: heading(t),
      TextBlock: textBlock(t),
      Image: image(t, media),
      Grid: grid(t),
      Spacer: spacer(t),
      ...extraBlocks,
    },
  };
};
