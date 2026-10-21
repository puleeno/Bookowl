export const PTE_CSS = `
.pte-wrap { border: 1px solid #e3e3e3; border-radius: 10px; background: #fff; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif; color: #303030; font-size: 14px; overflow: hidden; }
.pte-wrap * { box-sizing: border-box; }
.pte-wrap.pte-disabled { background: #f6f6f7; }

.pte-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 2px; padding: 6px; border-bottom: 1px solid #ebebeb; background: #fff; }
.pte-sep { width: 1px; align-self: stretch; min-height: 20px; background: #e3e3e3; margin: 2px 5px; }

.pte-btn { width: 28px; height: 28px; padding: 0; border: 0; background: transparent; color: #4a4a4a; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-family: inherit; font-size: 13px; line-height: 1; }
.pte-btn:hover { background: rgba(0, 0, 0, 0.06); color: #1a1a1a; }
.pte-btn:focus-visible { outline: 2px solid #005bd3; outline-offset: -2px; }
.pte-btn.pte-on { background: #e3e3e3; color: #1a1a1a; }
.pte-btn:disabled { opacity: 0.35; cursor: default; background: transparent; }
.pte-btn.pte-glyph { font-weight: 700; font-size: 13px; }
.pte-btn.pte-glyph.pte-italic { font-style: italic; font-family: Georgia, 'Times New Roman', serif; }
.pte-btn.pte-glyph.pte-strike { text-decoration: line-through; }
.pte-btn.pte-glyph.pte-underline { text-decoration: underline; }
.pte-btn.pte-head { width: auto; min-width: 30px; padding: 0 6px; font-size: 12px; font-weight: 650; letter-spacing: 0.02em; }
.pte-btn svg { width: 16px; height: 16px; display: block; }

.pte-body { padding: 12px 14px; }
.pte-body .ProseMirror { outline: none; min-height: inherit; line-height: 1.6; font-size: 14px; color: #303030; white-space: pre-wrap; word-break: break-word; }
.pte-body .ProseMirror p { margin: 0 0 8px; }
.pte-body .ProseMirror p:last-child { margin-bottom: 0; }
.pte-body .ProseMirror h2 { font-size: 17px; font-weight: 650; margin: 16px 0 6px; color: #1a1a1a; line-height: 1.4; }
.pte-body .ProseMirror h3 { font-size: 15px; font-weight: 650; margin: 14px 0 6px; color: #1a1a1a; line-height: 1.4; }
.pte-body .ProseMirror ul, .pte-body .ProseMirror ol { margin: 6px 0; padding-left: 24px; }
.pte-body .ProseMirror li { margin: 2px 0; }
.pte-body .ProseMirror li p { margin: 0; }
.pte-body .ProseMirror blockquote { margin: 10px 0; padding: 2px 0 2px 12px; border-left: 3px solid #e3e3e3; color: #616161; }
.pte-body .ProseMirror pre { background: #f6f6f7; border: 1px solid #ebebeb; border-radius: 8px; padding: 10px 12px; margin: 10px 0; overflow-x: auto; font-size: 13px; line-height: 1.5; }
.pte-body .ProseMirror code { background: #f6f6f7; border-radius: 4px; padding: 1px 4px; font-size: 13px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
.pte-body .ProseMirror pre code { background: none; padding: 0; border-radius: 0; font-size: inherit; }
.pte-body .ProseMirror a { color: #005bd3; text-decoration: underline; text-underline-offset: 2px; cursor: pointer; }
.pte-body .ProseMirror hr { border: 0; border-top: 1px solid #e3e3e3; margin: 16px 0; }
.pte-body .ProseMirror img { max-width: 100%; height: auto; border-radius: 8px; display: block; margin: 8px 0; }
.pte-body .ProseMirror img.ProseMirror-selectednode { outline: 2px solid #005bd3; outline-offset: 2px; }
.pte-body .ProseMirror p.is-editor-empty:first-child::before { content: attr(data-placeholder); color: #8a8a8a; pointer-events: none; height: 0; float: left; }
`;

let pteStyleInjected = false;

export function ensurePteStyles(): void {
  if (pteStyleInjected || typeof document === 'undefined') return;
  pteStyleInjected = true;
  const el = document.createElement('style');
  el.setAttribute('data-presto-editor', '1');
  el.textContent = PTE_CSS;
  document.head.appendChild(el);
}
