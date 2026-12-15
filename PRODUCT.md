# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

User-selected: Laravel 13, PHP 8.5+, Inertia 3, React 19, TypeScript, Tailwind CSS 4, shadcn/ui, Filament 5/Livewire 4, MySQL, Redis, Hostinger VPS. Prefer MIT-licensed official Laravel packages; no commercial Laravel products without explicit permission. See PRD.md for package selection rules.

## Users

PDAM customers photographing their water meter on a phone, potentially outside in bright daylight. Operators review readings and evidence on a desktop dashboard.

## Product Purpose

Customer-submitted water meter photographs, AI-assisted reading, consumption and simulated bill estimates, followed by human operator verification. MVP is a hackathon demonstration, not an official billing service.

## Operating Context

Customers confirm/correct AI suggestions; operators approve, correct, or reject with reasons. Private photos and audit history support traceability. Integration with PDAM/Lontara+ is not operational.

## Capabilities and Constraints

P0 scope is defined in PRD.md. No payment, native app, live leakage diagnosis, official tariff claims, public customer photos, or offline synchronization. Demo accounts/data must be labeled. Runtime PHP 8.5.13 is installed in Laragon; current terminal PATH still selects 8.4, so use an explicit runtime. Local MySQL credentials remain unconfigured.

## Brand Commitments

SwaCAM Air. User approved Indonesian task-first interface, light daylight-readable screens, Catat Meter as main action, previous meter reading and report status immediately visible. No official PDAM/Lontara+ logo or endorsement. Other visual decisions remain open.

## Evidence on Hand

PRD.md and D:\Project\chatgpt.md. External claims remain unverified. No authorized meter photo dataset or production integration credentials supplied.

## Product Principles

- AI suggests; people confirm and verify.
- Estimates are never presented as official bills.
- Keep the customer flow short and readable on a phone.
- Enforce account isolation and transaction integrity in the backend.

## Accessibility & Inclusion

WCAG 2.2 AA contrast, visible focus, keyboard access, touch targets at least 44px, text status in addition to color, and responsive layout from 360px.
