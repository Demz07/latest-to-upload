---
title: Mobile Login Bottom‑Sheet redesign (Option A)
date: 2026-06-03
---

## Goal
Create a native‑app‑like mobile login experience while keeping the desktop layout unchanged.

## Changes
1. **HTML** – moved the brand logo/name into a new fixed container `.auth-brand-top` placed above the bottom‑sheet.
2. **CSS (mobile media query ≤ 900px)**
   - Added `.auth-brand-top` with safe‑area‑aware top offset and centered layout.
   - Wrapped the login form in `.auth-bottom-sheet` that slides up from the bottom after the splash animation.
   - Adjusted the `.auth-bottom-sheet` to respect the top brand element.
3. **JS** – after the splash overlay finishes, the sheet becomes visible and the splash is hidden.

## Visual behavior
- On mobile, the brand logo appears centered near the top (≈ 24 px from safe‑area top).
- The login form slides up from the bottom, resembling a native bottom‑sheet.
- Desktop view (≥ 901 px) is untouched; the original two‑column hero layout remains.

## Accessibility & safe‑area
- Uses `env(safe-area-inset‑top)` to avoid notches.
- The brand container has `z-index:10` to stay above the sheet.

## No breaking changes
- All existing classes (`.auth-form-card`, `.auth-tabs`, etc.) retain their original styles.
- No PHP or backend changes; only front‑end markup and styling.
