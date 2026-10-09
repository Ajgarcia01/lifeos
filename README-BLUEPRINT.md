# Life OS Claude Code Blueprint

This folder contains the development specification/orchestration layer for Life OS. Copy its contents into the root of the Life OS repository before asking Claude Code to implement the application.

## Recommended first instruction to Claude Code

```text
Read CLAUDE.md and build the complete Life OS V1 autonomously following ROADMAP.md. Work phase by phase, run every quality gate, fix failures before continuing, and do not ask for confirmation between normal phases. Stop only for a genuine external blocker or when the V1 release candidate is complete.
```

The original product prompt has been split into maintainable product, architecture, module, agent, rule and skill files so Claude does not need one giant instruction document for every task.
