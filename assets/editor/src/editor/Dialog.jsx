import { useEffect, useRef } from 'react';
import { createPortal } from 'react-dom';

/** A modal window over the editor, closed with Escape. */
export const Dialog = ({ title, onClose, closeLabel, className = '', children, ...rest }) => {
  const dialog = useRef(null);
  useEffect(() => dialog.current.showModal(), []);

  return createPortal(
    <dialog
      ref={dialog}
      className={`puck-media ${className}`}
      aria-label={title}
      onClose={onClose}
      // Keys typed here must not reach the shortcuts of the editor (delete the selected block…).
      onKeyDown={(event) => event.stopPropagation()}
      {...rest}
    >
      <header className="puck-media__bar puck-media__title">
        <strong>{title}</strong>
        <button type="button" className="puck-media-button" onClick={() => dialog.current.close()}>{closeLabel}</button>
      </header>
      {children}
    </dialog>,
    document.body,
  );
};
