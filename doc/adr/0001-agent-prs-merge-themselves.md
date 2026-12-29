# Agent PRs merge themselves, except risky ones

The project should keep moving when the maintainer has no time, so an agent PR merges without a human once all checks pass and a reviewer agent has no objections. Changes that are costly to undo or that control the agents still wait for the maintainer: the list is in [agents.md](../agents.md#merging). This starts only after a trial of 10 PRs merged by hand.

We rejected merging everything by hand, because the work would stall and later issues would be blocked by unmerged ones. We rejected merging everything automatically, because a bad migration or a changed API response could land unseen, and agents could rewrite their own rules.
