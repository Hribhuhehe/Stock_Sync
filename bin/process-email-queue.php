#!/usr/bin/env php
<?php
require_once __DIR__ . '/../includes/mailer.php';
process_email_queue(isset($argv[1]) ? (int)$argv[1] : 20);
