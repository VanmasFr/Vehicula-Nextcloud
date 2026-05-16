<?php

declare(strict_types=1);

use OCP\Util;

Util::addScript(OCA\Vehicula\AppInfo\Application::APP_ID, OCA\Vehicula\AppInfo\Application::APP_ID . '-main');
Util::addStyle(OCA\Vehicula\AppInfo\Application::APP_ID, OCA\Vehicula\AppInfo\Application::APP_ID . '-main');

?>

<div id="vehicula"></div>
