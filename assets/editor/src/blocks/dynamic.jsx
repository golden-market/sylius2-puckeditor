// Blocks showing the catalogue. Prices and names live in Sylius: the shop renders them, in the
// editor too, so there is no second rendering to keep in step.
import { useEffect, useState } from 'react';
import { request } from '../api';
import { codesField } from '../fields/CodesField';
import { altFromLibrary } from '../media/alt';
import { imageField } from '../media/ImageField';

const cache = new Map();

const ServerBlock = ({ type, props, env, t }) => {
  const body = JSON.stringify({ type, props });
  const [result, setResult] = useState(() => cache.get(body));

  useEffect(() => {
    if (!env) return undefined;
    let outdated = false;
    const apply = (value) => {
      if (outdated) return;
      // Read by the checks made before publishing.
      env.unavailable.set(props.id, value.unavailable || []);
      setResult(value);
    };
    if (cache.has(body)) {
      apply(cache.get(body));
      return () => { outdated = true; };
    }
    const timer = setTimeout(() => {
      request(env.options.blockUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': env.options.csrfToken }, body })
        .then((value) => {
          cache.set(body, value);
          apply(value);
        })
        .catch(() => apply({ html: '', failed: true }));
    }, 400);
    return () => {
      outdated = true;
      clearTimeout(timer);
    };
  }, [body]);

  const visible = result?.html.replace(/<!--[\s\S]*?-->/g, '').trim();

  return (
    <>
      {result?.unavailable?.length ? (
        <p className="alert alert-warning py-1 small">{t('Not shown in the shop (disabled, out of stock, not in this channel or without variant):')} {result.unavailable.join(', ')}</p>
      ) : null}
      {visible
        // Links must not leave the editor.
        ? <div style={{ pointerEvents: 'none' }} dangerouslySetInnerHTML={{ __html: result.html }} />
        : <div className="border rounded p-3 text-center text-muted">{t(!result ? 'Loading…' : result.failed ? 'This block could not be displayed.' : 'Nothing to show yet: choose what to display.')}</div>}
    </>
  );
};

const dynamic = (t, env, type, label, fields, defaultProps) => ({
  label: t(label),
  fields,
  defaultProps,
  render: ({ puck, editMode, ...props }) => <ServerBlock type={type} props={props} env={env} t={t} />,
});

const numbers = (...values) => values.map((value) => ({ label: String(value), value }));
const options = (t, pairs) => pairs.map(([label, value]) => ({ label: t(label), value }));

export const dynamicBlocks = (t, env) => ({
  // A block of the admin, written once and shown wherever it is inserted.
  SharedBlock: dynamic(t, env, 'SharedBlock', 'Shared block', {
    block: {
      type: 'select',
      label: t('Block'),
      options: [{ label: '—', value: '' }, ...Object.entries(env?.options.sharedBlocks || {}).map(([value, label]) => ({ label, value }))],
    },
  }, { block: '' }),
  ProductGrid: {
    ...dynamic(t, env, 'ProductGrid', 'Products', {
      title: { type: 'text', label: t('Title') },
      source: { type: 'radio', label: t('Which products'), options: options(t, [['Newest', 'latest'], ['A category', 'category'], ['My choice', 'manual']]) },
      category: codesField(t, t('Category'), env, 'category', { single: true }),
      products: codesField(t, t('Products'), env, 'product'),
      count: { type: 'number', label: t('How many'), min: 1, max: 24 },
      columns: { type: 'select', label: t('Columns'), options: numbers(2, 3, 4) },
      display: { type: 'radio', label: t('Display'), options: options(t, [['Grid', 'grid'], ['Carousel', 'carousel']]) },
    }, { title: '', source: 'latest', category: '', products: [], count: 4, columns: 4, display: 'grid' }),
    // Only the fields of the chosen source.
    resolveFields: (data, { fields }) => Object.fromEntries(Object.entries(fields).filter(([name]) => !(
      (name === 'category' && data.props.source !== 'category')
      || (name === 'products' && data.props.source !== 'manual')
      || (name === 'count' && data.props.source === 'manual')
    ))),
  },
  FeaturedProduct: dynamic(t, env, 'FeaturedProduct', 'Featured product', {
    product: codesField(t, t('Product'), env, 'product', { single: true }),
    imageSide: { type: 'radio', label: t('Image side'), options: options(t, [['Left', 'left'], ['Right', 'right']]) },
    buttonLabel: { type: 'text', label: t('Button label') },
  }, { product: '', imageSide: 'left', buttonLabel: '' }),
  CategoryTiles: dynamic(t, env, 'CategoryTiles', 'Category tiles', {
    categories: codesField(t, t('Categories'), env, 'category', { max: 12 }),
    columns: { type: 'select', label: t('Columns'), options: numbers(2, 3, 4) },
  }, { categories: [], columns: 3 }),
  ProductTable: dynamic(t, env, 'ProductTable', 'Product table', {
    title: { type: 'text', label: t('Title') },
    productLabel: { type: 'text', label: t('Heading of the product column') },
    columns: {
      type: 'array',
      label: t('Column headings'),
      arrayFields: { label: { type: 'text', label: t('Title') } },
      defaultItemProps: { label: '' },
      getItemSummary: (column) => column.label || t('Column headings'),
    },
    rows: {
      type: 'array',
      label: t('Rows'),
      arrayFields: {
        product: codesField(t, t('Product'), env, 'product', { single: true }),
        label: { type: 'text', label: t('Name shown when no product is chosen') },
        cells: {
          type: 'array',
          label: t('Cells (one per column, in order)'),
          arrayFields: { text: { type: 'textarea', label: t('Text') } },
          defaultItemProps: { text: '' },
          getItemSummary: (cell) => cell.text || t('Cell'),
        },
      },
      defaultItemProps: { product: '', label: '', cells: [] },
      getItemSummary: (row) => row.label || row.product || t('Row'),
    },
  }, { title: '', productLabel: '', columns: [{ label: '' }], rows: [] }),
  Comparison: dynamic(t, env, 'Comparison', 'Comparison table', {
    products: codesField(t, t('Two to four products'), env, 'product', { max: 4 }),
  }, { products: [] }),
  ShoppableImage: { resolveData: altFromLibrary, ...dynamic(t, env, 'ShoppableImage', 'Shoppable image', {
    src: imageField(t, t('Image'), env?.media),
    alt: { type: 'text', label: t('Alternative text') },
    points: {
      type: 'array',
      label: t('Points'),
      arrayFields: {
        product: codesField(t, t('Product'), env, 'product', { single: true }),
        x: { type: 'number', label: t('Position from the left (%)'), min: 0, max: 100 },
        y: { type: 'number', label: t('Position from the top (%)'), min: 0, max: 100 },
      },
      defaultItemProps: { product: '', x: 50, y: 50 },
      getItemSummary: (point) => point.product || t('Point'),
    },
  }, { src: '', alt: '', points: [] }) },
});
