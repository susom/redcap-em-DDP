<?php
namespace Stanford\DDP;
/** @var  \Stanford\DDP\DDP $module **/

// Control Center helper (superusers only): shows the exact DDP web service URLs to configure, including the
// shared-secret key that DDP::requireSharedSecret() checks, percent-encoded so any characters in the secret survive
// the query string. Compares them with what Control Center currently has.
global $realtime_webservice_url_data, $realtime_webservice_url_metadata;

// The Control Center link does not restrict who can open this page: any logged-in user can request it directly.
// It shows the system-wide DDP secret, so only superusers may see it.
if (!\ExternalModules\ExternalModules::isSuperUser()) {
    http_response_code(403);
    exit("Not authorized. This page is for REDCap administrators.");
}

$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };

$secret = (string) $module->getSystemSetting('ddp-shared-secret');
if ($secret === '') {
    echo "<b>Set the <i>DDP web service shared secret</i> first</b> (Control Center &rarr; External Modules &rarr; DDP &rarr; "
        . "Configure). Until it is set, both DDP web services refuse every request.";
    exit();
}
$key = '&ddp_key=' . rawurlencode($secret);

$services = array(
    'Metadata' => array($module->getUrl("pages/DDP_metadata_service.php", true, true) . $key, (string) $realtime_webservice_url_metadata),
    'Data'     => array($module->getUrl("pages/DDP_data_service.php", true, true) . $key, (string) $realtime_webservice_url_data),
);

foreach ($services as $name => $urls) {
    list($expected, $configured) = $urls;
    if (hash_equals($expected, html_entity_decode($configured, ENT_QUOTES))) {
        echo "<p><b>" . $h($name) . " web service URL is set correctly.</b></p>";
    } else {
        echo "<p><b>Set the " . $h(strtolower($name)) . " web service URL</b> (Control Center &rarr; Dynamic Data Pull &rarr; "
            . "Custom) to exactly:</p><pre>" . $h($expected) . "</pre>"
            . "<p>" . ($configured === '' ? "It is currently empty." : "The current value is different (it is not shown here because it may contain the key).") . "</p>";
    }
}

exit();
