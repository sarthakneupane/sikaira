# Design system

Blade, Tailwind CSS 4, Alpine.js and Lucide icons (`mallardduck/blade-lucide-icons`). Live examples: `/admin/ui` (local and testing only).

## Theme

Colours are CSS variables in `resources/css/app.css`, redefined under `.dark`. Use the token utilities (`bg-card`, `bg-surface`, `bg-sidebar`, `bg-muted`, `text-muted-foreground`, `text-link`, `bg-primary`, `text-danger`, ...), never fixed palette colours. The theme follows the system until the user picks one. Controls use `rounded-lg`, cards `rounded-xl`, dialogs `rounded-2xl`. Headings use Mulish, everything else Instrument Sans. Use `text-link` for violet text and `bg-primary` for violet fills: they differ in dark mode.

## Page template

```blade
@extends('layouts.admin')
@section('title', 'Subjects')
@section('description', 'Manage the subjects students study.')
@section('actions')
    <x-button :href="route('admin.subjects.create')" icon="plus">New subject</x-button>
@endsection
@section('content')
    ...
@endsection
```

The layout provides the navigation, breadcrumbs, page header and flash toasts (`with('status', ...)` or `with('error', ...)`).

## Components

| Component | Main props | Notes |
|---|---|---|
| `x-button` | `variant` (primary, secondary, outline, ghost, danger, link), `size` (sm, md, lg, icon), `href`, `icon`, `loading`, `type` | Submits by default; pass `type="button"` otherwise. Icon-only buttons need `aria-label` |
| `x-input`, `x-textarea` | `name`, `label`, `value`, `hint` | Keep old input and show validation errors |
| `x-select` | `name`, `label`, `options` (value => text), `selected`, `placeholder`, `labelHidden` | Extra `<option>`s may go in the slot |
| `x-checkbox`, `x-radio` | `name`, `label`, `value`, `checked` | |
| `x-logo` | classes only | The Sikaira mark |
| `x-pill` | `seed` (a parent record id) | Coloured group label; the same parent always gets the same colour |
| `x-badge` | `color` (slate, green, amber, red, indigo) | |
| `x-card` | `title`, `description`; slots `actions`, `footer` | |
| `x-table` | slot `head` | Rows go in the default slot |
| `x-pagination` | `paginator`, `perPageOptions` | Keeps the query string |
| `x-empty-state` | `title`, `description`, `icon` | Slot holds the next action |
| `x-alert` | `type` (success, info, warning, error), `title`, `dismissible` | |
| `x-toast` | none | Already in the admin layout |
| `x-modal` | `name`, `title`, `description` | Open with `$dispatch('open-modal', 'name')` |
| `x-confirm-dialog` | `name`, `title`, `action`, `method`, `confirmLabel`, `variant` | Posts a CSRF-protected form |
| `x-dropdown`, `x-dropdown.item` | `label`, `align`; item `href`, `icon` | Slot `trigger` |
| `x-tabs`, `x-tabs.panel` | `tabs` (key => label); panel `name` | Add `x-cloak` to panels after the first |
| `x-tooltip` | `text`, `side` (top, right) | Never the only label of a control |
| `x-breadcrumbs` | `items` ([label, url]) | |
| `x-page-header` | `title`, `description`; slot `actions` | |
| `x-spinner`, `x-skeleton` | classes only | |
| `x-theme-toggle` | none | |

Icons: `<x-lucide-pencil class="size-4" aria-hidden="true" />`, or pass the name to an `icon` prop.

## Navigation

`layouts.admin` uses `layouts/shell.blade.php` (icon rail, contextual sidebar, mobile drawer). `layouts.student` has its own top bar with bottom tabs on phones. `config/navigation.php` defines, per area, the modules (rail icons or student tabs) and their items. `can` is a permission and only hides links, so every route must authorize too. `match` lists the route names that make a module current. Items with a `group` sit in a collapsible section.
