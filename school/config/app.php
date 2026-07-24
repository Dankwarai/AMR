<?php
// App-wide constants
define('APP_NAME',    'School Management System');
define('APP_URL', 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/school');
define('APP_VERSION', '1.0.0');

// Timezone
date_default_timezone_set('Africa/Lagos');
