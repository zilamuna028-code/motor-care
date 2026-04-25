<?php
// api/clear_pending.php
require_once __DIR__ . '/../config.php';
requireLogin();
getDB()->query("DELETE FROM pending_uid");
clearRegistrationScan();
jsonResponse(['status' => 'success']);
