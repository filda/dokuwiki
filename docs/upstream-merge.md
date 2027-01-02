# Merging upstream

We take over everything from upstream DokuWiki, features and fixes, except for the parts that DWA has
removed. The branch `upstream` marks how far we are. The workflow `upstream.yml` keeps an issue open with
the commits after it.

Urgent security fixes do not wait for a merge: `git cherry-pick -x` them into a PR of their own.

## Steps

1. Start the merge in a clean checkout or worktree. It creates a branch from `main`, commits nothing and
   prints a draft of the PR text with everything that is left to do.

   ```sh
   .github/upstream-merge.sh
   ```

2. Solve the conflicts, see below. To start again, `git merge --abort` and delete the branch; git remembers
   the conflicts that were already committed once (rerere).
3. Check every entry under "New files". Things DWA does not want are removed and their place is added to
   `.github/unwanted-files.txt`.
4. `git commit`, then run the checks (see [DEVELOPMENT.md](../DEVELOPMENT.md)). Further changes, such as
   adapted tests, can be separate commits.
5. Open the PR. In its text, say for every conflict how it was solved and, for a moved function, where the
   change went.
6. Merge the PR with **Create a merge commit**. Squash and rebase lose the link to upstream.
7. Check the link and move the branch. The next run of the workflow then closes the issue.

   ```sh
   git fetch origin main
   git merge-base --is-ancestor <upstream commit> origin/main && git push origin <upstream commit>:refs/heads/upstream
   ```

   `<upstream commit>` is the full hash of the commit that was merged.

## Conflicts

| Conflict | What to do |
|---|---|
| A function that we moved into a class | Keep our short function and make upstream's change in the class. Never just take our side: the change would be lost without a trace. |
| A file that we deleted | If its code lives elsewhere (e.g. `inc/Feed/` in the plugin `feedexport`), make the change there. Then `git rm` it. |
| A change that we had cherry-picked | Keep our side if it has the whole change. |
| A test in `_test/` | It belongs to the same path in `tests/`. Compare it with ours if there is one. |
| Libraries in `vendor/` | The script removes them. Update the library with Composer instead. |

- Upstream's code stays as it is. Its phpcs and PHPStan findings go into the baselines.
- PHPUnit here is newer than upstream's: data providers are static and use attributes instead of annotations.
- A merge without a conflict can still be wrong, e.g. when upstream starts to use something we removed.
  Read the whole diff of the PR.

## When the link is missing

The script stops if `main` does not contain the commit in the branch `upstream`. Then git would offer all the
processed commits again, as conflicts. This happens when the changes were cherry-picked or the PR was
squashed. The code is right and only the link is missing, so add it without changing any file and push it:

```sh
git switch main && git pull --ff-only
git merge --strategy=ours --message "Mark upstream as merged up to <upstream commit>" <upstream commit>
git diff --exit-code HEAD^1 && git push origin main
```

- List the commits that were skipped on purpose in the message, git will not offer them again.
- Push it at once. `git pull` with `pull.rebase` would replay upstream's commits instead of keeping the merge.
- If the PR was merged with a rebase, the solved conflicts may be missing in `main`. Check the code first.
