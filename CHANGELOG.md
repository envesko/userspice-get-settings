# Change history

## 2.0.0 (December 28, 2026)

- Updated the plugin for the UserSpice 6.2.1 installation and migration lifecycle.
  Migration `00001` removes the obsolete login hook, including disabled copies.
- Kept the default ID of 1 and the row object or `false` return value.
- Attributed guest lookup failures to the system actor and kept the signed-in
  user's ID for authenticated requests.
- Distinguished missing rows, multiple rows and database read errors in the log.
  A database exception during statement preparation now returns `false`.
- Added usage instructions in Plugin Manager. No configuration is required.
- Kept Delete available after a failed cleanup. Deactivation now attempts both
  cleanup steps and reports any that failed.
- Spice Shaker now reports migration failures immediately. Once the problem
  is fixed, reapply the same version with Update or Reload.

## 1.001 (February 3, 2020)

- Original imported version of the getSettings helper for UserSpice.
