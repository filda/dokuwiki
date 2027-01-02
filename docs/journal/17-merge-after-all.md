# 17. Merge after all

*31 December 2026 – 2 January 2027*

A week after deciding to [pick, not merge](14-upstream.md), everything we wanted from upstream was in DWA.
GitHub still said "25 commits behind". Filip didn't like it, and asked whether `git rerere` could make
a rebase bearable.

## Behind by history, not by code

`git cherry-pick` makes a new commit with a new hash. Git and GitHub compare the history, not the content, so
a picked commit still counts as missing. The number could only grow.

We tried the ways out in a throwaway clone:

- **Rebase with rerere** stopped ten times and would rewrite some two hundred published commits. Rerere replays
  the solution of a conflict it has already seen. In the next round of upstream commits the conflicts were new,
  and it solved none of the twelve files.
- **A plain merge** reported 14 files in conflict, mostly over changes we already had.
- **A merge that changes nothing**, `git merge --strategy=ours`, only writes down that upstream's commits are
  dealt with. No conflict, no changed file, and "behind" drops to zero.

Claude recommended to keep picking and to add such an empty merge after every batch. Then Filip brought advice
from elsewhere: merge normally, and pick only when needed. It was better. In December we had turned the merge
down because it takes everything, wanted or not. Since [chapter 15](15-upstream-classes.md) we do want
everything, except for what we have removed. The reason was gone and the rule had stayed.

So there is one empty merge, to settle the past, and ordinary merges from now on. In a trial on the second
batch, settling the past first cut the files in conflict from eight to three.

## What comes back quietly

Filip's next question was how we would watch for the things we don't want. Git reports a conflict when upstream
changes a file we deleted. It says nothing when upstream adds a new file next to it. A merge would
have brought back a piece of the LDAP plugin and tests in a directory where nothing runs them.

CI now checks a short list of places that must stay empty. Whoever removes another part of the core adds it there.

Then Filip asked for a guide and scripts, so that a language model does not have to work it all out anew each
time. The script starts the merge, moves the new tests, removes what the list forbids and writes down what is
left: real conflicts, moved functions, new files. Those need a decision. The steps are in
[docs/upstream-merge.md](../upstream-merge.md).

## What we learned

- **A decision lasts as long as its reasons.** "Pick, don't merge" was right on Christmas Day. We changed one of
  its reasons four days later and didn't look at it again until a number on GitHub bothered Filip.
- **A cosmetic complaint can point at a real problem.** "Behind" looked like vanity. Underneath, git really did
  not know what we had taken over, and every later merge would have paid for it.
- **A conflict is the good case.** It makes somebody look. What comes back without one needs a check of its own.
- **Write down what you skip.** After an empty merge git never offers the skipped commits again. The only record
  is its message, so they are listed there.
- **Scripts for the routine, people and models for the judgement.** We could test the script on the two batches we
  had already taken over by hand, because we knew how they should end.
