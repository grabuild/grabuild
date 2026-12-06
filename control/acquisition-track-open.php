<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$token = strtolower(trim((string)($_GET['t'] ?? '')));
if (preg_match('/^[a-f0-9]{48}$/', $token)) {
    $campaigns = read_json('acquisition_campaigns.json', []);
    $changed = false;
    foreach ($campaigns as &$campaign) {
        if (!empty($campaign['open_token']) && hash_equals((string)$campaign['open_token'], $token)) {
            $openedAt = gmdate('c');
            $country = strtoupper(trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
            if (!preg_match('/^[A-Z]{2}$/', $country) || in_array($country, ['XX','T1'], true)) $country = '';
            if (empty($campaign['opened_at'])) $campaign['opened_at'] = $openedAt;
            $campaign['open_count'] = (int)($campaign['open_count'] ?? 0) + 1;
            $campaign['last_opened_at'] = $openedAt;
            $campaign['last_open_country'] = $country !== '' ? $country : null;
            if (!isset($campaign['open_events']) || !is_array($campaign['open_events'])) $campaign['open_events'] = [];
            $campaign['open_events'][] = ['opened_at' => $openedAt, 'country' => $country !== '' ? $country : null];
            if (count($campaign['open_events']) > 30) $campaign['open_events'] = array_slice($campaign['open_events'], -30);
            $campaign['status'] = 'opened';
            $changed = true;
            $leadId = (string)($campaign['lead_id'] ?? '');
            break;
        }
    }
    unset($campaign);
    if ($changed) {
        write_json('acquisition_campaigns.json', $campaigns);
        if (!empty($leadId)) {
            $leads = read_json('acquisition_leads.json', []);
            foreach ($leads as &$lead) {
                if (($lead['id'] ?? '') === $leadId && ($lead['status'] ?? '') === 'email_sent') {
                    $lead['status'] = 'email_opened';
                    $lead['last_email_opened_at'] = gmdate('c');
                    break;
                }
            }
            unset($lead);
            write_json('acquisition_leads.json', $leads);
        }
    }
}
header('Content-Type: image/gif');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
echo base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=');
