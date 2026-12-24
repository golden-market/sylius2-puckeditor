import { GAP_CLASSES, classes, clamp } from '../values';

const numbers = (...values) => values.map((value) => ({ label: String(value), value }));

export const grid = (t) => ({
  label: t('Grid'),
  fields: {
    columns: { type: 'select', label: t('Columns'), options: numbers(1, 2, 3, 4) },
    columnsMobile: { type: 'select', label: t('Columns on mobile'), options: numbers(1, 2) },
    gap: {
      type: 'select',
      label: t('Gap'),
      options: [
        { label: t('None'), value: 'none' },
        { label: t('Small'), value: 'small' },
        { label: t('Normal'), value: 'normal' },
        { label: t('Large'), value: 'large' },
      ],
    },
    items: { type: 'slot' },
  },
  defaultProps: { columns: 2, columnsMobile: 1, gap: 'normal', items: [] },
  // In the editor Puck wraps each item in a div: it is the Bootstrap column, as `.col` is in Twig.
  render: ({ columns, columnsMobile, gap, items: Items }) => (
    <Items
      className={classes(
        'row',
        `row-cols-${clamp(columnsMobile, 1, 2, 1)}`,
        `row-cols-md-${clamp(columns, 1, 4, 2)}`,
        GAP_CLASSES[gap] || GAP_CLASSES.normal,
      )}
    />
  ),
});
