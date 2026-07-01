# ACCESSIBILITY.md

Target: **WCAG 2.2 AA**. Accessibility is a release gate, verified in M5/M6/M11.

## Principles
- Semantic HTML first; ARIA only to fill gaps, never to replace semantics.
- Full keyboard operability; visible focus on every interactive element.
- Color is never the sole information carrier; AA contrast for text and UI.

## Requirements
- **Landmarks:** `header`, `nav` (labeled), `main`, `aside` (TOC), `footer`.
- **Headings:** logical order, single `h1` per doc page.
- **Focus:** visible ring (see design system); focus not trapped except in intentional dialogs/drawers.
- **Search combobox:** ARIA combobox pattern, arrow/Enter/Esc support, `aria-activedescendant`.
- **Tabs (CodeGroup):** ARIA Tabs pattern with roving tabindex.
- **Drawer/mobile sidebar:** focus trap while open, Esc closes, returns focus to trigger.
- **Callouts:** `role="note"`; urgent variants may use `role="alert"` sparingly.
- **Motion:** honor `prefers-reduced-motion`.
- **Contrast:** body text ≥ 4.5:1; large text/UI ≥ 3:1; verify both themes.
- **Forms (admin/settings):** labels tied to inputs; errors announced; `aria-describedby` for help text.
- **Images:** meaningful `alt`; decorative images `alt=""`.
- **Live regions:** copy-to-clipboard and feedback confirmations announced politely.

## Testing
- Automated: axe-core in e2e (M11).
- Manual: keyboard-only walkthrough of reader + admin; screen-reader smoke test (NVDA/VoiceOver) on core flows.
