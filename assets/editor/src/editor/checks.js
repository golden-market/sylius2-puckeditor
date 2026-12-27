import { url } from '../values';

const walk = (blocks, visit) => (blocks || []).forEach((block) => {
  visit(block.type, block.props || {});
  walk(block.props?.items?.filter?.((item) => item.type && item.props), visit);
});

/** What an editor probably forgot. Warnings only: publishing stays possible. */
export const check = (data, unavailable, t) => {
  const warnings = [];
  const warn = (message, detail = '') => warnings.push(detail ? `${t(message)} ${detail}` : t(message));
  let mainTitles = 0;

  walk(data.content, (type, props) => {
    if (type === 'Heading' && props.level === 'h1') mainTitles += 1;
    if (type === 'Image' && !url(props.src)) warn('An image block has no image.');
    if (['Image', 'ShoppableImage'].includes(type) && url(props.src) && !props.alt) warn('An image has no alternative text:', props.src);
    if (type === 'Logos' && (props.items || []).some((item) => item.src && !item.alt)) warn('A logo has no name (alternative text).');
    if (type === 'Button' && (!props.label || !url(props.url))) warn('A button has no label or no link.');
    if (type === 'Hero' && Boolean(props.buttonLabel) !== Boolean(url(props.buttonUrl))) warn('The button of a banner has no label or no link.');
    if (type === 'PromoBanner' && [props.start, props.end].some((date) => date && !/^\d{4}-\d{2}-\d{2}$/.test(date))) warn('A promotion date is not written YYYY-MM-DD.');
    if (type === 'FeaturedProduct' && !props.product) warn('A featured product block is empty.');
    if (type === 'CategoryTiles' && !props.categories?.length) warn('A category tiles block is empty.');
    if (['DataTable', 'ProductTable'].includes(type) && !props.rows?.length) warn('A table block is empty.');
    if (type === 'Video' && !props.url) warn('A video block is empty.');
    if (type === 'Comparison' && (props.products?.length || 0) < 2) warn('A comparison table needs two products.');
    if (type === 'ProductGrid' && ((props.source === 'manual' && !props.products?.length) || (props.source === 'category' && !props.category))) warn('A product block is empty.');
    if (unavailable.get(props.id)?.length) warn('Not shown in the shop (disabled, out of stock, not in this channel or without variant):', unavailable.get(props.id).join(', '));
  });
  if (mainTitles > 1) warn('The page has more than one main title (H1).');

  return warnings;
};
