# UI & Design System Contract: Enterprise Shell (Phase 1)

**Date**: 2026-11-14
**Feature**: `001-phase1-foundation`

## Color & Typography Tokens

| Token | Hex | Usage |
|---|---|---|
| Primary Navy | `#142B4B` | Active sidebar navigation, primary action buttons, top institutional accent, focus rings |
| Primary Navy Hover | `#0F213A` | Hover/active states on primary buttons and navigation |
| Background | `#FFFFFF` | Cards, modals, data table surfaces, top header bar |
| Secondary Background | `#F8FAFC` | Application canvas background, table header strips, subtle inset panels |
| Text Primary | `#111827` | Headings, table cell primary values, form labels |
| Text Secondary | `#64748B` | Captions, breadcrumbs, timestamps, helper text |
| Border | `#E2E8F0` | Card borders, table dividers, input borders |
| Success | `#16A34A` | Active badges, completed backup status, success toasts |
| Warning | `#F59E0B` | Pending MFA notice, rate-limit warning, inactive account badge |
| Danger | `#DC2626` | Validation errors, destructive confirmation actions, failed backup/login badges |

## Layout Anatomy

1. **Left Sidebar** (`256px` desktop fixed, slide-over drawer on mobile `< 1024px`):
   - Top institutional emblem + pondok short name (from `settings`).
   - Categorized navigation links filtered strictly via `@can(...)` / module registry (`CoreDashboard`, `System` section in Phase 1; placeholders for future modules are **never** rendered as fake links).
2. **Top Navigation Bar** (`64px` height):
   - Mobile sidebar toggle button, active breadcrumb trail, current user role badge(s), and account dropdown (Profile, MFA Security, Change Password, Sign Out).
3. **Main Content Canvas** (`#F8FAFC` background, max readable container padding):
   - Page header (Title, subtitle, primary contextual action button).
   - Role-adapted dashboard summary widgets (no heavy unindexed cross-table queries).
   - Reusable enterprise components.

## Reusable Blade Component Contracts

- `<x-layouts.app :title="..." :breadcrumbs="[...]">` — Authenticated enterprise shell.
- `<x-layouts.guest :title="...">` — Centered card layout for Sign In, Password Reset, and MFA Challenge.
- `<x-icon name="..." class="w-5 h-5" />` — Inline Lucide SVG icon component (no client JS dependency).
- `<x-ui.card title="..." subtitle="...">` — Standard `#FFFFFF` bordered container.
- `<x-ui.badge variant="success|warning|danger|neutral|primary">` — Status pill.
- `<x-ui.button variant="primary|secondary|danger|ghost" size="sm|md">` — Accessible button with loading spinner support (`wire:loading`).
- `<x-ui.modal name="...">` — Alpine.js focus-aware dialog.
- `<x-ui.confirm-dialog>` — Reusable confirmation prompt for sensitive actions (deactivation, role change, manual backup).
- `<x-ui.toast-container />` — Global notification listener triggered by session flash or Livewire `$this->dispatch('toast', ...)`.
- `<x-ui.empty-state icon="..." title="..." description="...">` — Structured zero-results / empty table state.
- `<x-ui.form-field label="..." name="..." required>` — Label, input slot, helper text, and inline server validation error.
