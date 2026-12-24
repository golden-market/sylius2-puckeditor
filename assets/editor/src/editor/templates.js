// Starting points for an empty page.
const block = (type, props) => ({ type, props: { id: `${type}-${crypto.randomUUID()}`, ...props } });
const heading = (text, level = 'h1') => block('Heading', { text, level, alignment: 'left', color: '' });
const text = (content) => block('TextBlock', { content, alignment: 'left', padding: 'none', textColor: '', backgroundColor: '', border: false });

export const templates = (t) => [
  {
    name: t('Landing page'),
    content: () => [
      block('Hero', { image: '', mobileImage: '', title: t('Title'), text: t('Text'), buttonLabel: t('Discover'), buttonUrl: '', alignment: 'center', height: 'medium' }),
      block('CategoryTiles', { categories: [], columns: 3 }),
      block('ProductGrid', { title: t('New arrivals'), source: 'latest', category: '', products: [], count: 4, columns: 4, display: 'grid' }),
      block('Reassurance', { items: [{ title: t('Delivery'), text: '', image: '' }, { title: t('Returns'), text: '', image: '' }, { title: t('Secure payment'), text: '', image: '' }] }),
    ],
  },
  {
    name: t('Brand page'),
    content: () => [
      heading(t('Brand name')),
      text(`<p>${t('Present the brand.')}</p>`),
      block('ProductGrid', { title: t('Products'), source: 'category', category: '', products: [], count: 8, columns: 4, display: 'grid' }),
    ],
  },
  {
    name: t('Buying guide'),
    content: () => [
      heading(t('Buying guide')),
      text(`<p>${t('Explain how to choose.')}</p>`),
      block('Comparison', { products: [] }),
      block('Faq', { title: t('Questions'), items: [{ question: t('Question'), answer: t('Answer') }] }),
    ],
  },
  {
    name: t('Legal text'),
    content: () => [heading(t('Title')), text(`<h2>${t('Article')} 1</h2><p>${t('Text')}</p>`)],
  },
];
