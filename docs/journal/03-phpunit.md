# 3. PHPUnit 9 to 12

*15–16 December 2026*

The tests ran on PHPUnit 9. We went up one major version at a time, each ending with no deprecations,
notices or warnings, a review and a commit. Rector did the mechanical part.

- **9 to the latest 9.x:** nothing to fix, a good place to start from.
- **10:** the file name must match the class name, so all `*.test.php` files were renamed. Data providers
  became static.
- **11:** annotations became attributes.
- **12:** mocks that expect nothing became stubs.

We stopped at 12, because 13 needs a newer PHP than our minimum, 8.3.

## What we learned

- **A test that never ran.** The test of the translations had sat in the repository without ever being
  executed. Once enabled, it found 112 translation keys that no longer exist in English.
- **Rector crashed** until it was updated too, and it missed the tests until it could load DokuWiki's own
  base class.
- **Time limits need a PHP extension.** Without `pcntl`, PHPUnit can't stop a test that hangs. It is
  missing on Windows, so limits don't apply there.
- **Hidden deprecations.** `php.ini` still hides PHP's own deprecations, because an old library in the
  tests would break about 60 of them. That debt remains.
