# UserSpice getSettings Plugin

Access your UserSpice settings with a single `getSettings()` call anywhere in your code.
No additional queries to write, no configuration required.

## Changes in 2.0.0

**Released December 28, 2026.** This version targets UserSpice 6.2.1.

- Activation removes the obsolete login hook from 1.001.
- A successful lookup still returns a row object. A failed lookup returns
  `false` and distinguishes missing rows, multiple matches and database
  read errors in the log.
- Guest lookup failures use the system actor (0). Signed-in requests keep
  the current user's ID.

See the [change history](CHANGELOG.md) and the [upgrade steps](#upgrading-from-1001).

## About

The helper works on pages without a header or navigation. UserSpice loads it
when the plugin is active and you include `users/init.php`.

Download UserSpice from [userspice.com](https://userspice.com/).

## Setting Up

### Recommended (via Spice Shaker)

1. Open **Spice Shaker** in the UserSpice Admin Dashboard.
2. Search for **getSettings Function**. If the result does not show **v2.0.0**,
   [install it manually](#manually).
3. Choose **Download**, then **Check it Out!**.
4. As a master account, open **Plugin Manager** and choose **Activate** for **getSettings Function**.

### Manually

1. Download and extract `getsettings.zip` from the 2.0.0 GitHub release.
   GitHub's automatic source ZIP uses a different folder name.
2. Copy the `getsettings` folder into `usersc/plugins/`. The manifest should
   be at `usersc/plugins/getsettings/info.xml`.
3. As a master account, open **Plugin Manager** and activate **getSettings Function**.

## Using getSettings

Call `getSettings()` to read the current site's settings. Most UserSpice
installations store these settings in a single row with ID `1`. The row ID
is the value of `settings.id` in the current database. Because `1` is the
default ID, `getSettings()` is shorthand for `getSettings(1)`.

```php
require_once 'users/init.php';

$row = getSettings();
if ($row !== false) {
    echo safeReturn($row->site_name);
}
```

Only pass a different ID if you need another row. For example, `getSettings(7)`
looks for ID `7` in the same `settings` table. It does not switch sites or
databases.

Only read fields the visitor may see. The returned object contains the entire
row, which can include private settings. Do not print or log the whole object.

If a lookup returns `false`, check the `getSettings` log category for the
requested ID and reason. If the plugin is optional, check
`function_exists('getSettings')` before calling it.

## Upgrading from 1.001

Check callers before deactivating the plugin. UserSpice stops loading the
helper on subsequent requests while the plugin is inactive.

- **Active installation.** If Spice Shaker lists **2.0.0**, choose **Update**
  to run the migration automatically. For a manual upgrade, deactivate the
  plugin, replace the `getsettings` folder and activate it again.
- **Inactive installation.** Replace the folder and leave the plugin inactive
  until you need it. The next activation removes the disabled login hook.

Migration `00001` removes the old login hook without changing settings rows.
The plugin has no tables of its own.

### If cleanup fails

- **Delete** keeps the files and the inactive listing if database cleanup fails.
  Correct the database problem and choose **Delete** again.
- **Deactivate** reports which cleanup steps failed. After fixing the problem,
  activate and deactivate again to retry them.
- **Migration** can fail after the files have been extracted. Correct the
  reported problem, then use **Update** or **Reload** in Spice Shaker to
  reapply the same version immediately. For a manual installation, leave the
  plugin active and open **Admin > Updates** when the last check is more than
  three hours old.

After replacing files, allow PHP's OPcache to recheck them before retrying.
If timestamp checks are disabled, use your normal deployment cache refresh.

## Local regression test

From the repository root, run the lifecycle tests with PHP CLI, PDO SQLite
and `proc_open` enabled.

```sh
php .github/tests/lifecycle.php
```

The tests use a temporary SQLite database to check migration retries,
deactivation and deletion. The installer excludes the test files.

## Questions or Issues

Open a GitHub issue for a bug or feature request. Include the plugin,
UserSpice and PHP versions and the steps to reproduce the problem.
Leave private settings out of reports. Please discuss new features in an
issue before opening a pull request.

Check PHP changes with PHP CS Fixer using the included `.php-cs-fixer.php`
configuration.

For general UserSpice help, visit the [UserSpice Discord](https://discord.gg/j25FeHu).

## Source

Version 1.001 came from `src/getsettings` in the UserSpice plugins collection
at revision `aad62a35f3f4b8e13ff7df81ea0110f58e886790`.

---

© 2026 **Envesko**. [Envesko](https://envesko.com/) develops and maintains this plugin under the [MIT License](LICENSE).
