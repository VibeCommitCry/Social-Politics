# Coding agents

Scheduled agents keep the project moving while the maintainer is away. This file holds the rules they follow.

**Status:** agreed, not yet set up. Self-merging is off (see [Trial period](#trial-period)).

## Coding runs

Three Claude Code scheduled cloud runs a day. Each run handles one issue, in this order:

1. If an agent PR has failing checks or reviewer objections, fix that PR instead of starting an issue. After two failed attempts, leave it for the maintainer.
2. Stop if 5 PRs are waiting for the maintainer.
3. Take the next eligible issue and open a PR for it.

An issue is eligible when all of these hold:

- It is labelled `ready-for-agent`. The repo is public, so the label is what makes an issue trusted.
- It has acceptance criteria.
- It depends on no unmerged PR. Skip it rather than branch from that PR.
- It is backend work. The frontend is not designed yet.
- It is a single task, not a spec or an epic.

Order: bugs first, then what the [first launch](use-case/Project-Overview.md#5-first-launch) needs, then what comes later, then the extras.

**Unclear issue:** comment the question on the issue, label it `needs-info` and take the next one. Guess only on details that are easy to change later, and name each guess in the PR.

**Live data:** the cloud environment may reach the Tweede Kamer API, to check real field names and values. Tests use mocks.

## Merging

A reviewer agent reviews every agent PR. A PR merges itself when all checks pass and the reviewer has no objections.

These PRs always wait for the maintainer:

- database migrations
- dependencies
- CI
- Docker
- agent instructions, including this file and `AGENTS.md`
- the [project overview](use-case/Project-Overview.md)
- a changed or removed API response (a new endpoint may merge itself)

The reasoning is in [ADR 0001](adr/0001-agent-prs-merge-themselves.md).

### Trial period

The maintainer merges the first 10 agent PRs. Self-merging starts after that, if they rarely needed correcting. The maintainer makes that call and updates the status above.

## Planning

When fewer than 6 `ready-for-agent` issues are open, a planning agent drafts up to 10 new ones from the [project overview](use-case/Project-Overview.md), with acceptance criteria and in the order above. It never adds the `ready-for-agent` label: the maintainer approves a draft by adding it. With nothing approved, coding runs stop.

## Still to set up

- Scheduled cloud runs for coding, review and planning.
- Network access to the Tweede Kamer API in the cloud environment.
- Required status checks in the ruleset for `Development` and `main`.
- Check that the ruleset's extra approval for unattributed changes does not block self-merging.
- Check that the plan's usage limits cover three runs a day plus review and planning.
