import { classes, clamp } from '../values';

export const spacer = (t) => ({
  label: t('Spacer'),
  fields: {
    height: { type: 'number', label: t('Height (px)'), min: 0, max: 500 },
    line: { type: 'radio', label: t('Line'), options: [{ label: t('No'), value: false }, { label: t('Yes'), value: true }] },
  },
  defaultProps: { height: 20, line: false },
  render: ({ height, line }) => (
    <div className={classes('puck-spacer', line && 'border-top')} style={{ height: `${clamp(height, 0, 500, 20)}px` }} aria-hidden="true" />
  ),
});
