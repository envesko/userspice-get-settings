<?php

if (!isset($user, $master_account) || !$user->isLoggedIn() || !in_array($user->data()->id, $master_account)) {
    return;
}

include __DIR__ . '/plugin_info.php';
pluginActive($plugin_name);
?>
<style nonce="<?= htmlspecialchars($userspice_nonce ?? '') ?>">
    .getsettings-help { max-width: 46rem; overflow-wrap: anywhere; }
    .getsettings-help h2 {
        background: linear-gradient(135deg, #2ea5cb, #2edcb7);
        color: #0f1117;
        border-radius: .6rem;
        padding: .75rem 1rem;
        font-weight: 600;
    }
    .getsettings-help p + p { margin-top: .75rem; }
    .getsettings-help code {
        overflow-wrap: anywhere;
        color: var(--bs-primary-text-emphasis, inherit);
    }
</style>
<section class="getsettings-help mx-auto mt-2">
    <h2 class="h4 mb-3"><i class="fa fa-gear me-2" aria-hidden="true"></i>Using getSettings</h2>
    <div class="card">
        <div class="card-body">
            <p>After loading <code>users/init.php</code>, call <code>getSettings()</code> to read
                the current site's settings. Most UserSpice installations have just one row
                in the current database's <code>settings</code> table.</p>
            <p>The row ID is the value in the <code>id</code> column. It's usually <code>1</code>,
                so <code>getSettings()</code> is shorthand for <code>getSettings(1)</code>.
                If you need another row, pass its ID. For ID <code>7</code>, use
                <code>getSettings(7)</code>.</p>
            <p>Check for <code>false</code> before reading a property. If a lookup fails, see
                the <code>getSettings</code> entries in the UserSpice logs.</p>
            <p>This plugin has no settings to configure.</p>
        </div>
    </div>
</section>
