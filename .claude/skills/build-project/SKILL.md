# Skill — Build Life OS V1

Use when the user asks to build the complete project autonomously.

## Procedure

1. Read `CLAUDE.md`, `PRODUCT.md`, `ARCHITECTURE.md`, `ROADMAP.md`.
2. Inspect repository state; do not assume it is empty.
3. Identify the first incomplete roadmap phase.
4. Read all relevant module specs/rules.
5. For each phase:
    - plan non-trivial work with the architect agent;
    - implement backend and frontend;
    - add tests during implementation;
    - run the phase quality gate;
    - fix failures;
    - ask QA/reviewer to inspect the result where useful;
    - correct blockers/high-severity findings;
    - update roadmap progress;
    - continue automatically.
6. Stop only for a genuine external blocker or when V1 release-candidate checks are complete.
7. Provide one concise final report and list any manual external configuration still required.

Do not request approval between normal phases.
