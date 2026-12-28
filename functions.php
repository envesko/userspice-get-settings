<?php

if (!function_exists('getSettings')) {
    /** Return the requested settings row, or false unless exactly one row was read. */
    function getSettings($id = 1)
    {
        global $user;

        // UserSpice catches errors from execute(), but a native prepare() can throw.
        try {
            $result = DB::getInstance()->query('SELECT * FROM settings WHERE id = ?', [$id]);
            if ($result->error()) {
                $reason = 'Database read failed (SQLSTATE ' . $result->errorInfo()[0] . ')';
            } elseif ($result->count() === 1) {
                return $result->first();
            } else {
                $reason = $result->count() === 0 ? 'Row not found' : 'Multiple rows found';
            }
        } catch (PDOException $e) {
            $reason = 'Database read failed (SQLSTATE ' . $e->getCode() . ')';
        }

        $actor = isset($user) && $user->isLoggedIn() ? $user->data()->id : 0;
        $label = is_numeric($id) ? $id : '(non-numeric)';
        try {
            logger($actor, 'getSettings', "Settings ID #$label. $reason.");
        } catch (PDOException $e) {
            // The logger uses the same database. Keep the lookup's false return on failure.
            error_log('getSettings could not write to the UserSpice log.');
        }

        return false;
    }
}
