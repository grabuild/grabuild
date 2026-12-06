<?php
// Copy to config.php on the CRM subdomain. Never commit real credentials.
return [
  'db' => [
    'host' => 'localhost',
    'name' => 'YOUR_SEPARATE_CRM_DATABASE',
    'user' => 'YOUR_CRM_DB_USER',
    'pass' => 'CHANGE_THIS',
    'charset' => 'utf8mb4',
  ],
  'app' => [
    'base_url' => 'https://crm.grabuild.com',
    'timezone' => 'Asia/Dhaka',
    'session_name' => 'grabuild_crm_session',
  ],
  'smtp' => [
    'host' => '',
    'port' => 587,
    'username' => '',
    'password' => '',
    'encryption' => 'tls',
    'from_email' => '',
    'from_name' => 'Grabuild',
  ],
  'storage_path' => __DIR__ . '/storage',
];
