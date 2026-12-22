# 5. Mutation testing

*17–22 December 2026*

Coverage says that a line ran, not that anyone checked the result. Infection changes the code in small
ways, such as `<` to `<=`, and runs the tests. If they still pass, the mutant escaped and the tests have
a hole.

| Full run    | Mutants | Time     | Caught | Escaped |
|-------------|---------|----------|--------|---------|
| 19 December | 25,927  | 8 h 27 m | 77.9 % | 5,710   |
| 21 December | 26,811  | 7 h 16 m | 89.8 % | 2,718   |

The first run showed where to look. The classes in `inc/Ui` were executed by tests, but only 15 % of their
mutants were caught: the pages were rendered and nobody looked at the HTML. We went through the weakest
areas one by one, and `inc/Ui` reached 87 %.

A full run takes a night, so it stays local and rare. For daily work we mutate one directory, and
`--only-covering-test-cases` cut one such run from an estimated three hours to 15 minutes.

## What we learned

- **It is hungry.** The machine went down during a run with 4 threads. Two threads and a capped container
  have been fine.
- **It sees only classes.** Global functions are never mutated, and that is about 30 % of the code we
  measure. Another reason to get rid of them.
- **100 % is not the goal.** Some mutants change nothing you could observe, and many only swap pieces of
  HTML. Some code prints its output and exits, so no test in the same process can check it.
- **Slow tests hid mutants.** With a 10 second limit, mutants covered by slow tests were skipped. A
  60 second limit made the runs longer and the numbers honest.
