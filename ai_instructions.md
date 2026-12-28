# getSettings integration

After UserSpice initialization, call `getSettings($id = 1)` and check for
`false` before using properties. If the plugin is optional, check
`function_exists('getSettings')` first. The helper returns the full settings
object. Expose only fields the caller is allowed to see.

UserSpice loads `functions.php` for active plugins. No login, header or footer
hook is required. The plugin owns no settings rows. Migration `00001` in
`migrate.php` removes the obsolete login registration from 1.001. Keep
future migrations repeatable and preserve existing migration IDs.
