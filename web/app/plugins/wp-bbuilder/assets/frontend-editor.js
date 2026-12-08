/**
 * BBuilder Front-End Editor — Interactivity API Store
 */
import { store, getContext, getElement, withSyncEvent } from '@wordpress/interactivity';

store( 'wp-bbuilder-frontend-editor', {
  state: {
    activeBlockIndex: null,
    originalHTML: '',
    originalOuterHTML: '',
    currentAlign: '',
    isTextField: false,
  },

  actions: {
    editBlock: withSyncEvent( ( event ) => {
      const ctx = getContext();
      const { state } = store( 'wp-bbuilder-frontend-editor' );
      const { ref } = getElement();
      if ( event.target.closest( '.wpbb-fie-block' ) !== ref ) return;

      const inner = wpbbFieFindEditableElement( ref, ctx.editableSelector );
      if ( ! inner || ( ctx.editableSelector && ! inner.contains( event.target ) ) ) return;

      if ( state.isEditing ) {
        if ( state.activeBlockIndex === ctx.blockIndex && event.target.closest( 'a' ) ) {
          event.preventDefault();
        }
        return;
      }

      // Keep links in the block editable without navigating on the first click.
      if ( event.target.closest( 'a' ) ) {
        event.preventDefault();
      }
      const selection = window.getSelection();
      const range = wpbbFieRangeAtClick( inner, selection, event );

      state.activeBlockIndex = ctx.blockIndex;
      state.originalHTML = inner.innerHTML;
      state.originalOuterHTML = inner.outerHTML;
      state.currentAlign = wpbbFieGetAlignment( inner );
      state.isTextField = Boolean( ctx.editableSelector );
      state.isEditing = true;
      state.message = '';

      ctx.active = true;
      inner.contentEditable = ctx.blockIndex === 'title' ? 'plaintext-only' : 'true';
      inner.classList.add( 'wpbb-fie-editable-element' );
      inner.focus( { preventScroll: true } );
      if ( selection ) {
        selection.removeAllRanges();
        selection.addRange( range );
      }

      setTimeout( () => {
        wpbbFiePositionInlineToolbar();
        wpbbFieUpdateAlignmentButtons( state.currentAlign );
      }, 0 );
    } ),

    formatInline( event ) {
      if ( event ) {
        event.preventDefault();
        event.stopPropagation();
      }
      const el = getElement();
      const command = el.ref.dataset.wpbbCommand;
      const activeInner = wpbbFieGetActiveEditable();
      if ( ! command || ! activeInner ) return;

      activeInner.focus();
      document.execCommand( command, false, null );
    },

    setAlignment( event ) {
      if ( event ) {
        event.preventDefault();
        event.stopPropagation();
      }
      const el = getElement();
      const align = el.ref.dataset.wpbbAlign || '';
      const activeInner = wpbbFieGetActiveEditable();
      if ( ! activeInner ) return;

      wpbbFieApplyAlignment( activeInner, align );
      const { state } = store( 'wp-bbuilder-frontend-editor' );
      state.currentAlign = align;
      wpbbFieUpdateAlignmentButtons( align );
      activeInner.focus();
    },

    cancel( event ) {
      if ( event ) {
        event.preventDefault();
        event.stopPropagation();
      }
      const { state } = store( 'wp-bbuilder-frontend-editor' );
      const activeEl = document.querySelector( '.wpbb-fie-active' );
      if ( activeEl ) {
        const inner = activeEl.querySelector( '.wpbb-fie-editable-element, [contenteditable="true"]' );
        if ( inner ) {
          if ( state.originalOuterHTML ) {
            inner.outerHTML = state.originalOuterHTML;
          } else {
            inner.innerHTML = state.originalHTML;
            inner.contentEditable = 'false';
            inner.classList.remove( 'wpbb-fie-editable-element' );
          }
        }
      }
      wpbbFieResetState( state );
      wpbbFieHideInlineToolbar();
    },

    async save( event ) {
      if ( event ) {
        event.preventDefault();
        event.stopPropagation();
      }
      const { state } = store( 'wp-bbuilder-frontend-editor' );
      const activeEl = document.querySelector( '.wpbb-fie-active' );
      if ( ! activeEl ) return;
      const inner = activeEl.querySelector( '.wpbb-fie-editable-element, [contenteditable="true"]' );
      if ( ! inner ) return;

      state.isSaving = true;
      state.message = '';

      const isPageTitle = state.activeBlockIndex === 'title';
      const changes = isPageTitle
        ? { title: inner.innerText }
        : { blockIndex: state.activeBlockIndex, newContent: inner.innerHTML, newHTML: wpbbFieGetCleanOuterHTML( inner ) };

      try {
        const resp = await fetch( isPageTitle ? state.titleEndpoint : state.endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': state.restNonce,
          },
          body: JSON.stringify( { postId: state.postId, ...changes } ),
        } );

        if ( ! resp.ok ) {
          const err = await resp.json().catch( () => ( {} ) );
          throw new Error( err.message || 'Save failed' );
        }

        if ( isPageTitle ) {
          const saved = await resp.json();
          inner.textContent = saved.title;
        }
        inner.contentEditable = 'false';
        inner.classList.remove( 'wpbb-fie-editable-element' );
        state.message = 'Saved';
        wpbbFieHideInlineToolbar();
        setTimeout( () => { state.message = ''; }, 2000 );
        wpbbFieResetState( state );
      } catch ( err ) {
        state.message = 'Error: ' + err.message;
        state.isSaving = false;
      }
    },
  },

  callbacks: {
    syncEditable() {
      const ctx = getContext();
      const { state } = store( 'wp-bbuilder-frontend-editor' );
      if ( state.activeBlockIndex !== ctx.blockIndex ) {
        ctx.active = false;
      }
    },
  },
} );

function wpbbFieFindEditableElement( blockEl, selector = 'p, h1, h2, h3, h4, h5, h6, li, blockquote, pre' ) {
  if ( ! blockEl ) return null;
  return blockEl.querySelector( selector );
}

function wpbbFieGetActiveEditable() {
  const activeEl = document.querySelector( '.wpbb-fie-active' );
  if ( ! activeEl ) return null;
  return activeEl.querySelector( '.wpbb-fie-editable-element, [contenteditable="true"]' );
}

function wpbbFieGetCleanOuterHTML( editable ) {
  const clone = editable.cloneNode( true );
  clone.removeAttribute( 'contenteditable' );
  clone.classList.remove( 'wpbb-fie-editable-element' );
  if ( clone.getAttribute( 'class' ) === '' ) {
    clone.removeAttribute( 'class' );
  }
  return clone.outerHTML;
}

function wpbbFieRangeAtClick( editable, selection, event ) {
  if ( selection && selection.rangeCount && ! selection.isCollapsed &&
    editable.contains( selection.anchorNode ) && editable.contains( selection.focusNode ) ) {
    return selection.getRangeAt( 0 ).cloneRange();
  }

  const range = document.createRange();
  const { clientX, clientY } = event;
  if ( event.detail > 0 ) {
    const position = document.caretPositionFromPoint?.( clientX, clientY );
    if ( position && editable.contains( position.offsetNode ) ) {
      range.setStart( position.offsetNode, position.offset );
      return range;
    }
    const pointRange = document.caretRangeFromPoint?.( clientX, clientY );
    if ( pointRange && editable.contains( pointRange.startContainer ) ) {
      return pointRange;
    }
  }

  range.selectNodeContents( editable );
  range.collapse( false );
  return range;
}

function wpbbFieGetAlignment( editable ) {
  if ( ! editable ) return '';
  if ( editable.classList.contains( 'has-text-align-center' ) ) return 'center';
  if ( editable.classList.contains( 'has-text-align-right' ) ) return 'right';
  if ( editable.classList.contains( 'has-text-align-left' ) ) return 'left';
  const inlineAlign = ( editable.style.textAlign || '' ).toLowerCase();
  return [ 'left', 'center', 'right' ].includes( inlineAlign ) ? inlineAlign : '';
}

function wpbbFieApplyAlignment( editable, align ) {
  editable.classList.remove( 'has-text-align-left', 'has-text-align-center', 'has-text-align-right' );
  editable.style.textAlign = '';

  if ( [ 'left', 'center', 'right' ].includes( align ) ) {
    editable.classList.add( 'has-text-align-' + align );
  }
}

function wpbbFieUpdateAlignmentButtons( align ) {
  document.querySelectorAll( '.wpbb-fie-align-btn' ).forEach( ( button ) => {
    const buttonAlign = button.dataset.wpbbAlign || '';
    button.setAttribute( 'aria-pressed', buttonAlign === align ? 'true' : 'false' );
  } );
}

function wpbbFiePositionInlineToolbar() {
  const toolbar = document.querySelector( '.wpbb-fie-inline-toolbar' );
  const activeEl = document.querySelector( '.wpbb-fie-active' );
  if ( ! toolbar || ! activeEl || activeEl.querySelector( '[contenteditable="plaintext-only"]' ) ) return;

  toolbar.classList.add( 'wpbb-fie-inline-toolbar-visible' );
  const rect = activeEl.getBoundingClientRect();
  const width = toolbar.offsetWidth || 360;
  const height = toolbar.offsetHeight || 42;
  const margin = 12;
  const maxLeft = Math.max( margin, window.innerWidth - width - margin );
  const left = Math.min( Math.max( rect.left, margin ), maxLeft );
  let top = rect.top - height - margin;

  if ( top < margin ) {
    top = rect.bottom + margin;
  }

  toolbar.style.left = left + 'px';
  toolbar.style.top = top + 'px';
}

function wpbbFieHideInlineToolbar() {
  const toolbar = document.querySelector( '.wpbb-fie-inline-toolbar' );
  if ( ! toolbar ) return;
  toolbar.classList.remove( 'wpbb-fie-inline-toolbar-visible' );
  toolbar.style.left = '';
  toolbar.style.top = '';
}

function wpbbFieResetState( state ) {
  state.isEditing = false;
  state.isSaving = false;
  state.activeBlockIndex = null;
  state.originalHTML = '';
  state.originalOuterHTML = '';
  state.currentAlign = '';
  state.isTextField = false;
}

window.addEventListener( 'scroll', wpbbFiePositionInlineToolbar, { passive: true } );
window.addEventListener( 'resize', wpbbFiePositionInlineToolbar );

// Keep the text selection alive while toolbar buttons are clicked.
document.addEventListener( 'mousedown', ( event ) => {
  if ( event.target && event.target.closest( '.wpbb-fie-inline-toolbar' ) ) {
    event.preventDefault();
  }
} );
