<?php

require_once __DIR__.'/config/config.php';
require_once BASE_PATH.'/app/helpers.php';
logout_user();
redirect('/index.php');
