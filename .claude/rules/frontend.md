# Frontend Rules

Applies to Vue/TypeScript/Inertia work.

- Vue 3 Composition API with `<script setup lang="ts">`.
- Type page props and reusable domain objects.
- Prefer Inertia/server state over unnecessary global client state.
- Keep pages focused on composition and components focused on reusable UI/behavior.
- Extract composables for reusable reactive logic, not arbitrary wrappers.
- Use shared UI components consistently.
- Provide loading/submitting/error/empty states where relevant.
- Mobile behavior is part of feature completion, not a later rewrite.
- Avoid dense enterprise dashboard aesthetics.
- Accessibility basics: labels, keyboard-accessible interactions, semantic controls, visible focus.
- Do not duplicate backend validation rules as the only source of truth; client hints complement server validation.
