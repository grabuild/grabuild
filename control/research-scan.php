<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function wr_json(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function wr_host_ips(string $host): array {
    $ips = [];
    if (filter_var($host, FILTER_VALIDATE_IP)) $ips[] = $host;
    else {
        $a = @gethostbynamel($host);
        if (is_array($a)) $ips = array_merge($ips, $a);
        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_AAAA);
            if (is_array($records)) foreach ($records as $r) if (!empty($r['ipv6'])) $ips[] = $r['ipv6'];
        }
    }
    $ips = array_values(array_unique($ips));
    if (!$ips) throw new RuntimeException('The website hostname could not be resolved.');
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new RuntimeException('This address resolves to a private or reserved network and cannot be scanned.');
        }
    }
    return $ips;
}
function wr_normalise_url(string $url): ?string {
    $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($url === '' || strlen($url) > 2048) return null;
    $p = @parse_url($url);
    if (!$p || empty($p['scheme']) || empty($p['host'])) return null;
    if (!in_array(strtolower($p['scheme']), ['http','https'], true) || isset($p['user']) || isset($p['pass'])) return null;
    $host = strtolower(rtrim($p['host'], '.'));
    if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) return null;
    $port = isset($p['port']) ? (int)$p['port'] : (strtolower($p['scheme']) === 'https' ? 443 : 80);
    if (!(($port === 80 && strtolower($p['scheme']) === 'http') || ($port === 443 && strtolower($p['scheme']) === 'https'))) return null;
    try { wr_host_ips($host); } catch (Throwable $e) { return null; }
    $path = $p['path'] ?? '/';
    if ($path === '') $path = '/';
    $out = strtolower($p['scheme']) . '://' . $host;
    if (isset($p['port']) && !(($p['port'] === 80 && strtolower($p['scheme']) === 'http') || ($p['port'] === 443 && strtolower($p['scheme']) === 'https'))) $out .= ':' . $port;
    $out .= $path;
    if (isset($p['query'])) $out .= '?' . $p['query'];
    return $out;
}
function wr_fetch(string $url, int $timeout = 9): array {
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is not enabled on this hosting account.');
    $current = $url;
    $originHost = strtolower((string)parse_url($url, PHP_URL_HOST));
    for ($hop = 0; $hop <= 3; $hop++) {
        $p = parse_url($current);
        $host = strtolower((string)$p['host']);
        $ips = wr_host_ips($host);
        $port = (int)($p['port'] ?? (strtolower($p['scheme']) === 'https' ? 443 : 80));
        $headers = [];
        $ch = curl_init($current);
        $resolve = [];
        foreach ($ips as $ip) $resolve[] = $host . ':' . $port . ':' . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_MAXREDIRS => 0, CURLOPT_USERAGENT => 'GrabuildWebsiteResearchBot/1.0 (+https://grabuild.com/)',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.5'],
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROXY => '',
            CURLOPT_ENCODING => '', CURLOPT_RESOLVE => $resolve,
            CURLOPT_HEADERFUNCTION => static function($ch, $line) use (&$headers) {
                $len = strlen($line); $parts = explode(':', $line, 2);
                if (count($parts) === 2) $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                return $len;
            },
            CURLOPT_WRITEFUNCTION => static function($ch, $chunk) use (&$body) {
                if (!isset($body)) $body = '';
                if (strlen($body) + strlen($chunk) > 2097152) return 0;
                $body .= $chunk; return strlen($chunk);
            }
        ]);
        $body = '';
        $started = microtime(true);
        $result = curl_exec($ch);
        $errno = curl_errno($ch); $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $ttfb = (float)curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME);
        $total = (float)curl_getinfo($ch, CURLINFO_TOTAL_TIME);
        $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        if ($result === false && $errno !== 0) throw new RuntimeException('Could not fetch page: ' . $error);
        if (in_array($status, [301,302,303,307,308], true) && !empty($headers['location'])) {
            if ($hop === 3) throw new RuntimeException('Too many redirects.');
            $redirectUrl = wr_absolute($current, $headers['location']);
            $safe = $redirectUrl ? wr_normalise_url($redirectUrl) : null;
            if (!$safe) throw new RuntimeException('Redirect target was blocked by URL safety checks.');
            if (!wr_same_host($safe, $originHost)) throw new RuntimeException('Cross-domain redirects are not followed by this scanner.');
            $current = $safe; continue;
        }
        return ['url'=>$current,'status'=>$status,'headers'=>$headers,'body'=>$body,'type'=>$type,'ttfb'=>round($ttfb*1000,1),'total'=>round($total*1000,1),'bytes'=>strlen($body)];
    }
    throw new RuntimeException('Redirect handling failed.');
}
function wr_domain_age(string $host): array {
    $domain = strtolower(preg_replace('/^www\\./i', '', trim($host)));
    $unknown = ['status'=>'unavailable','registration_date'=>'','age'=>'Unavailable','expiry_date'=>'','detail'=>'Registration data was not available from RDAP.'];
    if ($domain === '' || filter_var($domain, FILTER_VALIDATE_IP) || !str_contains($domain, '.')) return $unknown;
    $current = 'https://rdap.org/domain/' . rawurlencode($domain);
    for ($hop = 0; $hop <= 4; $hop++) {
        $p = @parse_url($current);
        if (!$p || strtolower((string)($p['scheme'] ?? '')) !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['pass']) || (isset($p['port']) && (int)$p['port'] !== 443)) return $unknown;
        $hostName = strtolower((string)$p['host']);
        try { $ips = wr_host_ips($hostName); } catch (Throwable $e) { return $unknown; }
        $resolve = [];
        foreach ($ips as $ip) $resolve[] = $hostName . ':443:' . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip);
        $headers = []; $body = '';
        $ch = curl_init($current);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 7, CURLOPT_MAXREDIRS => 0,
            CURLOPT_USERAGENT => 'GrabuildWebsiteResearchBot/1.0 (+https://grabuild.com/)',
            CURLOPT_HTTPHEADER => ['Accept: application/rdap+json, application/json'],
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => $resolve,
            CURLOPT_HEADERFUNCTION => static function($ch, $line) use (&$headers) {
                $len = strlen($line); $parts = explode(':', $line, 2);
                if (count($parts) === 2) $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                return $len;
            },
            CURLOPT_WRITEFUNCTION => static function($ch, $chunk) use (&$body) {
                if (strlen($body) + strlen($chunk) > 1048576) return 0;
                $body .= $chunk; return strlen($chunk);
            }
        ]);
        $ok = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($ok === false) return $unknown;
        if (in_array($status, [301,302,303,307,308], true) && !empty($headers['location'])) {
            if ($hop === 4) return $unknown;
            $next = wr_absolute($current, $headers['location']);
            if (!$next || strtolower((string)parse_url($next, PHP_URL_SCHEME)) !== 'https') return $unknown;
            $current = $next;
            continue;
        }
        if ($status !== 200) return $unknown;
        $data = json_decode($body, true);
        if (!is_array($data) || !is_array($data['events'] ?? null)) return $unknown;
        $dates = [];
        foreach ($data['events'] as $event) {
            $action = strtolower((string)($event['eventAction'] ?? ''));
            if (in_array($action, ['registration','creation'], true) && !isset($dates['registration'])) $dates['registration'] = (string)($event['eventDate'] ?? '');
            if (in_array($action, ['expiration','registrar expiration'], true) && !isset($dates['expiration'])) $dates['expiration'] = (string)($event['eventDate'] ?? '');
        }
        if (empty($dates['registration'])) return $unknown;
        try {
            $registered = new DateTimeImmutable($dates['registration']);
            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            if ($registered > $now) return $unknown;
            $diff = $registered->diff($now);
            $parts = [];
            if ($diff->y) $parts[] = $diff->y . ' year' . ($diff->y === 1 ? '' : 's');
            if ($diff->m) $parts[] = $diff->m . ' month' . ($diff->m === 1 ? '' : 's');
            if (!$parts) $parts[] = max(0, $diff->d) . ' day' . ($diff->d === 1 ? '' : 's');
            $expiry = '';
            if (!empty($dates['expiration'])) {
                try { $expiry = (new DateTimeImmutable($dates['expiration']))->format('d M Y'); } catch (Throwable $e) {}
            }
            return [
                'status'=>'available',
                'registration_date'=>$registered->format('d M Y'),
                'age'=>implode(', ', $parts),
                'expiry_date'=>$expiry,
                'detail'=>'Domain registration date: ' . $registered->format('d M Y') . ($expiry !== '' ? ' · Expiry: ' . $expiry : '') . '. Source: RDAP.'
            ];
        } catch (Throwable $e) { return $unknown; }
    }
    return $unknown;
}
function wr_absolute(string $base, string $href): ?string {
    $href = trim($href);
    if ($href === '' || $href[0] === '#' || preg_match('~^(mailto:|tel:|javascript:|data:)~i', $href)) return null;
    $bp = parse_url($base);
    if (!$bp || empty($bp['scheme']) || empty($bp['host'])) return null;
    $origin = strtolower($bp['scheme']) . '://' . strtolower($bp['host']) . (isset($bp['port']) ? ':' . $bp['port'] : '');
    if (str_starts_with($href, '//')) $href = $bp['scheme'] . ':' . $href;
    elseif (!preg_match('~^https?://~i', $href)) {
        if (str_starts_with($href, '?')) $href = $origin . ($bp['path'] ?? '/') . $href;
        elseif (str_starts_with($href, '/')) $href = $origin . $href;
        else $href = $origin . rtrim(dirname($bp['path'] ?? '/'), '/') . '/' . $href;
    }
    $p = @parse_url($href);
    if (!$p || empty($p['scheme']) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return null;
    $scheme = strtolower($p['scheme']);
    if (!in_array($scheme, ['http','https'], true)) return null;
    $host = strtolower(rtrim($p['host'], '.'));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) return null;
    if (isset($p['port']) && !(($scheme === 'http' && (int)$p['port'] === 80) || ($scheme === 'https' && (int)$p['port'] === 443))) return null;
    $segments = [];
    foreach (explode('/', $p['path'] ?? '/') as $segment) {
        if ($segment === '' || $segment === '.') continue;
        if ($segment === '..') { array_pop($segments); continue; }
        $segments[] = $segment;
    }
    $path = '/' . implode('/', $segments);
    if (isset($p['path']) && str_ends_with($p['path'], '/') && $path !== '/') $path .= '/';
    return $scheme . '://' . $host . $path . (isset($p['query']) ? '?' . $p['query'] : '');
}
function wr_same_host(string $url, string $host): bool { $candidate=strtolower((string)parse_url($url,PHP_URL_HOST));$base=strtolower($host);return $candidate===$base||preg_replace('/^www\\./','',$candidate)===preg_replace('/^www\\./','',$base); }
function wr_seen_key(string $url): string {
    $p = parse_url($url);
    if (!$p || empty($p['host'])) return $url;
    $path = $p['path'] ?? '/';
    if ($path !== '/') $path = rtrim($path, '/');
    $query = [];
    if (!empty($p['query'])) {
        parse_str($p['query'], $query);
        foreach (array_keys($query) as $key) {
            if (preg_match('/^(utm_.+|gclid|fbclid|msclkid|yclid)$/i', (string)$key)) unset($query[$key]);
        }
        ksort($query);
    }
    return preg_replace('/^www\\./','',strtolower($p['host'])) . $path . ($query ? '?' . http_build_query($query) : '');
}
function wr_priority(string $url): int {
    $p = strtolower((string)parse_url($url, PHP_URL_PATH));
    if ($p === '/' || $p === '') return 0;
    foreach (['about','who-we-are','company'] as $s) if (str_contains($p,$s)) return 1;
    foreach (['service','what-we-do','solution'] as $s) if (str_contains($p,$s)) return 2;
    foreach (['contact','get-in-touch'] as $s) if (str_contains($p,$s)) return 3;
    foreach (['blog','article','news','insight'] as $s) if (str_contains($p,$s)) return 4;
    return 5;
}
function wr_sitemap_urls(string $sitemapUrl, string $host, int $depth = 0): array {
    if ($depth > 1) return [];
    $fetch = wr_fetch($sitemapUrl, 3);
    if ($fetch['status'] !== 200 || strlen($fetch['body']) > 2097152) return [];
    $xml = @simplexml_load_string($fetch['body'], 'SimpleXMLElement', LIBXML_NONET);
    if (!$xml) return [];
    $urls = [];
    $locs = $xml->xpath('//*[local-name()="loc"]') ?: [];
    $isIndex = strtolower($xml->getName()) === 'sitemapindex';
    foreach (array_slice($locs, 0, $isIndex ? 2 : 400) as $loc) {
        $candidate = wr_absolute($sitemapUrl, (string)$loc);
        if (!$candidate || !wr_same_host($candidate, $host)) continue;
        if ($isIndex) {
            try { $urls = array_merge($urls, wr_sitemap_urls($candidate, $host, $depth + 1)); } catch (Throwable $e) {}
        } else {
            $urls[] = $candidate;
        }
    }
    return array_values(array_unique($urls));
}
function wr_html_data(array $fetch, string $baseHost): array {
    $html = $fetch['body']; $dom = new DOMDocument();
    $old = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING|LIBXML_NOERROR|LIBXML_NONET);
    libxml_clear_errors(); libxml_use_internal_errors($old);
    $xp = new DOMXPath($dom);
    $val = static function(string $q) use ($xp): string { $n=$xp->query($q); return $n && $n->length ? trim((string)$n->item(0)->nodeValue) : ''; };
    $meta = [];
    foreach ($xp->query('//meta[@name or @property]') as $m) {
        $k = strtolower($m->getAttribute('name') ?: $m->getAttribute('property'));
        if ($k !== '') $meta[$k] = trim($m->getAttribute('content'));
    }
    $headings=[]; foreach ($xp->query('//h1|//h2|//h3|//h4|//h5|//h6') as $n) $headings[]=['tag'=>strtolower($n->nodeName),'text'=>trim($n->textContent)];
    $images=[]; foreach ($xp->query('//img') as $n) $images[]=['src'=>$n->getAttribute('src'),'alt'=>$n->getAttribute('alt')];
    $links=[]; foreach ($xp->query('//a[@href]') as $n) { $u=wr_absolute($fetch['url'],$n->getAttribute('href')); if($u)$links[]=['url'=>$u,'text'=>trim($n->textContent)]; }
    $schema=[]; foreach ($xp->query('//script[@type="application/ld+json"]') as $n) $schema[]=trim($n->textContent);
    $schemaInfo=['names'=>[],'types'=>[],'addresses'=>[]];
    $walkSchema=function($node) use (&$walkSchema,&$schemaInfo): void {
        if (!is_array($node)) return;
        if (isset($node['@type'])) foreach ((array)$node['@type'] as $type) if(is_string($type)) $schemaInfo['types'][]=$type;
        if (isset($node['name']) && is_string($node['name']) && trim($node['name'])!=='') $schemaInfo['names'][]=trim($node['name']);
        if (isset($node['address'])) {
            $address=$node['address'];
            if (is_string($address) && trim($address)!=='') $schemaInfo['addresses'][]=trim($address);
            elseif (is_array($address)) {
                $parts=[];
                foreach(['streetAddress','addressLocality','addressRegion','postalCode','addressCountry'] as $key) if(!empty($address[$key])&&is_string($address[$key])) $parts[]=trim($address[$key]);
                if($parts)$schemaInfo['addresses'][]=implode(', ',$parts);
            }
        }
        foreach($node as $value) if(is_array($value)) $walkSchema($value);
    };
    foreach($schema as $jsonSchema){$decoded=json_decode($jsonSchema,true);if(is_array($decoded))$walkSchema($decoded);}
    foreach($schemaInfo as $key=>$values)$schemaInfo[$key]=array_values(array_unique($values));
    $text = preg_replace('/\s+/u',' ',trim($dom->textContent));
    $title=$val('//title'); $canonical=''; $cn=$xp->query('//link[contains(concat(" ",normalize-space(@rel)," ")," canonical ")]/@href'); if($cn&&$cn->length)$canonical=wr_absolute($fetch['url'],$cn->item(0)->nodeValue) ?: (string)$cn->item(0)->nodeValue;
    $emails=[]; preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',$html,$em); foreach($em[0]??[] as $e)if(!str_ends_with(strtolower($e),'.png')&&!str_ends_with(strtolower($e),'.jpg'))$emails[]=strtolower($e);
    $phones=[]; preg_match_all('/(?:\+?\d[\d\s().\-]{7,}\d)/',$text,$ph); foreach($ph[0]??[] as $v){$v=trim($v);if(strlen(preg_replace('/\D/','',$v))>=9)$phones[]=$v;}
    $social=[]; $whatsapp=[]; foreach($links as $l) { if(preg_match('~(facebook\.com|instagram\.com|linkedin\.com|x\.com|twitter\.com|youtube\.com|tiktok\.com)~i',$l['url']))$social[]=$l['url']; if(preg_match('~(wa\.me/|api\.whatsapp\.com/|whatsapp\.com/send)~i',$l['url']))$whatsapp[]=$l['url']; }
    $main=$val('//main'); $h1=[]; foreach($headings as $h)if($h['tag']==='h1')$h1[]=$h['text'];
    $cms = wr_detect_cms($html, $fetch['headers'] ?? [], $fetch['url'] ?? '');
    return ['cms'=>$cms,'title'=>$title,'description'=>$meta['description']??'','meta'=>$meta,'headings'=>$headings,'h1'=>$h1,'canonical'=>$canonical,'robots_meta'=>$meta['robots']??'','images'=>$images,'links'=>$links,'schema'=>$schema,'schema_info'=>$schemaInfo,'text'=>substr($text,0,30000),'emails'=>array_values(array_unique($emails)),'phones'=>array_values(array_unique($phones)),'social'=>array_values(array_unique($social)),'whatsapp'=>array_values(array_unique($whatsapp)),'word_count'=>str_word_count(strip_tags($text)),'main_text'=>$main,'technology'=>['wordpress'=>(stripos($html,'wp-content')!==false||stripos($html,'wp-includes')!==false),'shopify'=>(stripos($html,'cdn.shopify.com')!==false),'wix'=>(stripos($html,'wixstatic.com')!==false),'webflow'=>(stripos($html,'webflow.js')!==false),'joomla'=>(stripos($html,'com_content')!==false),'drupal'=>(stripos($html,'drupal-settings-json')!==false),'squarespace'=>(stripos($html,'static.squarespace.com')!==false),'ghost'=>(stripos($html,'ghost.io')!==false),'magento'=>(stripos($html,'mage/cookies')!==false||stripos($html,'Magento_')!==false),'react'=>(stripos($html,'react')!==false||stripos($html,'__NEXT_DATA__')!==false),'nextjs'=>(stripos($html,'__NEXT_DATA__')!==false),'vue'=>(stripos($html,'vue')!==false),'angular'=>(stripos($html,'ng-version')!==false),'jquery'=>(stripos($html,'jquery')!==false),'bootstrap'=>(stripos($html,'bootstrap')!==false),'tailwind'=>(stripos($html,'tailwindcss')!==false),'gtm'=>(stripos($html,'googletagmanager.com')!==false),'ga4'=>(stripos($html,'gtag/js')!==false||stripos($html,'google-analytics.com')!==false),'facebook_pixel'=>(stripos($html,'connect.facebook.net')!==false),'hotjar'=>(stripos($html,'static.hotjar.com')!==false),'clarity'=>(stripos($html,'clarity.ms')!==false),'linkedin_insight'=>(stripos($html,'snap.licdn.com')!==false),'verification_meta'=>($meta['google-site-verification']??'')]];
}
function wr_detect_cms(string $html, array $headers, string $url): array {
    $haystack = strtolower($html . "\n" . $url);
    $server = strtolower((string)($headers['server'] ?? ''));
    $powered = strtolower((string)($headers['x-powered-by'] ?? ''));
    $has = static function(array $patterns) use ($haystack): bool {
        foreach ($patterns as $pattern) if (preg_match($pattern, $haystack)) return true;
        return false;
    };
    $cms = [
        'WordPress' => ['~wp-content/|wp-includes/|wp-json|name=["]generator["][^>]+wordpress~i'],
        'Shopify' => ['~cdn\\.shopify\\.com|shopify-section|myshopify\\.com~i'],
        'Wix' => ['~wixstatic\\.com|wix-code|wixsite\\.com~i'],
        'Webflow' => ['~webflow\\.js|website-files\\.com|data-wf-page~i'],
        'Joomla' => ['~com_content|/media/system/js/|option=com_~i'],
        'Drupal' => ['~drupal-settings-json|/sites/default/files/|drupal\\.js~i'],
        'Squarespace' => ['~static\\.squarespace\\.com|squarespace-cdn\\.com~i'],
        'Ghost' => ['~ghost\\.io|ghost-content|content/images/.*ghost~i'],
        'Magento / Adobe Commerce' => ['~mage/cookies|magento_\\w+|static/version\\d+/frontend/|mage-cache~i'],
        'PrestaShop' => ['~prestashop|/modules/ps_|content=\\"prestashop~i'],
        'OpenCart' => ['~catalog/view/theme|index\\.php\\?route=|opencart~i'],
        'BigCommerce' => ['~bigcommerce\\.com|cdn\\d+\\.bigcommerce\\.com|stencil-utils~i'],
        'TYPO3' => ['~typo3conf/|typo3temp/|content=\\"typo3~i'],
        'Blogger' => ['~blogger\\.com|blogspot\\.com|blogger\\.js~i'],
        'HubSpot CMS' => ['~js\\.hs-scripts\\.com|hs-sites\\.com|hubspot\\.com/hs/hsstatic~i'],
        'Duda' => ['~duda\\.co|dm-templates|dudaone~i'],
    ];
    foreach ($cms as $name => $patterns) {
        if ($has($patterns)) return ['label'=>$name,'type'=>'cms','confidence'=>'Detected'];
    }

    $frameworks = [
        'Laravel' => ['~laravel_session|livewire\\.js|csrf-token[^>]+laravel~i'],
        'Symfony' => ['~symfony|_profiler|_wdt/|data-controller=\\"symfony~i'],
        'CodeIgniter' => ['~ci_session|codeigniter|index\\.php/[^\\"]+~i'],
        'Yii' => ['~yii\\.js|yii_csrf_token|yii\\\\csrf~i'],
        'CakePHP' => ['~cakephp|cake\\.php|cake_csrf~i'],
        'Django' => ['~csrfmiddlewaretoken|django\\.contrib|/static/admin/~i'],
        'Ruby on Rails' => ['~rails-ujs|actioncable|csrf-param[^>]+authenticity_token~i'],
        'ASP.NET' => ['~__viewstate|__eventvalidation|\\.aspx(?:[?#"]|$)~i'],
        'Express.js' => ['~express\\.js|x-powered-by: express~i'],
    ];
    foreach ($frameworks as $name => $patterns) {
        if ($has($patterns) || ($name === 'Express.js' && str_contains($powered, 'express'))) {
            return ['label'=>'Custom application — '.$name,'type'=>'framework','confidence'=>'Likely'];
        }
    }

    $phpEvidence = str_contains($powered, 'php')
        || preg_match('~php(?:/|$)~i', $server)
        || preg_match('~PHPSESSID|\\.php(?:[?#"\\s]|$)~i', $html);
    if ($phpEvidence) return ['label'=>'Custom PHP (Likely)','type'=>'custom','confidence'=>'Likely'];

    $otherEvidence = str_contains($powered, 'asp.net') || str_contains($powered, 'python')
        || str_contains($powered, 'ruby') || str_contains($powered, 'node.js');
    if ($otherEvidence) return ['label'=>'Other custom-built (Likely)','type'=>'custom','confidence'=>'Likely'];

    return ['label'=>'Unknown / Not enough evidence','type'=>'unknown','confidence'=>'Unconfirmed'];
}
function wr_save_scan(string $id, array $data): bool {
    $file='website-research-'.$id.'.json';
    return write_json($file,$data);
}
function wr_load_scan(string $id): array {
    if (!preg_match('/^[a-f0-9]{24}$/',$id)) throw new RuntimeException('Invalid scan ID.');
    return read_json('website-research-'.$id.'.json',[]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') wr_json(['ok'=>false,'error'=>'POST required.'],405);
if (!csrf_valid()) wr_json(['ok'=>false,'error'=>'Your session expired. Reload the page and try again.'],403);
$action=(string)($_POST['action']??'');
try {
    if ($action==='start') {
        if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is not enabled. Please enable the cURL extension in cPanel PHP Extensions.');
        if (!class_exists('DOMDocument')) throw new RuntimeException('The PHP DOM extension is not enabled. Please enable DOM in cPanel PHP Extensions.');
        $input=trim((string)($_POST['url']??''));
        if ($input==='') throw new RuntimeException('Enter a website URL.');
        if (!preg_match('~^https?://~i',$input)) $input='https://'.$input;
        $url=wr_normalise_url($input);
        if (!$url) throw new RuntimeException('Enter a valid public HTTP or HTTPS website address.');
        $p=parse_url($url); $id=bin2hex(random_bytes(12));
        $scan=['id'=>$id,'url'=>$url,'host'=>strtolower($p['host']),'created_at'=>gmdate('c'),'status'=>'running','queue'=>[$url],'seen'=>[wr_seen_key($url)=>true],'pages'=>[],'errors'=>[],'robots'=>'Not checked','sitemap_urls'=>[],'sitemap_pages'=>[],'internal_discovered'=>[],'contacts'=>['emails'=>[],'phones'=>[],'social'=>[],'whatsapp'=>[]],'external_links'=>[],'all_headings'=>[],'all_text'=>'','dns'=>[],'domain_age'=>wr_domain_age((string)$p['host'])];
        foreach(['A'=>DNS_A,'AAAA'=>DNS_AAAA,'MX'=>DNS_MX,'NS'=>DNS_NS,'TXT'=>DNS_TXT] as $label=>$type) if(function_exists('dns_get_record')){$r=@dns_get_record($scan['host'],$type);$scan['dns'][$label]=is_array($r)?array_slice($r,0,12):[];}
        wr_save_scan($id,$scan);
        wr_json(['ok'=>true,'id'=>$id,'message'=>'Scan started.']);
    }
    if (in_array($action, ['step','status','save_lead'], true)) {
        $id=(string)($_POST['id']??''); $scan=wr_load_scan($id);
        if (!$scan) throw new RuntimeException('Scan not found or expired.');
        if ($action==='save_lead') {
            if ($scan['status'] !== 'complete') throw new RuntimeException('Complete the website scan before saving this lead.');
            $leads = read_json('acquisition_leads.json', []);
            if (!is_array($leads)) $leads = [];
            $normalise = static fn($value) => strtolower(rtrim(trim((string)$value), '/'));
            $website = (string)($scan['url'] ?? '');
            $home = $scan['pages'][0] ?? [];
            foreach ($scan['pages'] as $candidatePage) {
                if (parse_url((string)($candidatePage['url'] ?? ''), PHP_URL_PATH) === '/') { $home = $candidatePage; break; }
            }
            $schemaNames = []; $schemaTypes = []; $addresses = [];
            foreach ($scan['pages'] as $page) {
                $info = $page['schema_info'] ?? [];
                $schemaNames = array_merge($schemaNames, $info['names'] ?? []);
                $schemaTypes = array_merge($schemaTypes, $info['types'] ?? []);
                $addresses = array_merge($addresses, $info['addresses'] ?? []);
            }
            $businessName = trim((string)($schemaNames[0] ?? $home['meta']['og:site_name'] ?? $home['meta']['application-name'] ?? ''));
            if ($businessName === '') $businessName = (string)parse_url($website, PHP_URL_HOST);
            $industryMap = [
                'electrician'=>'Electricians','electricalcontractor'=>'Electricians',
                'roofingcontractor'=>'Roofers','roofer'=>'Roofers',
                'treecare'=>'Tree Surgeons','arborist'=>'Tree Surgeons','treecarebusiness'=>'Tree Surgeons',
                'dentist'=>'Dentists','dentistoffice'=>'Dentists',
                'plumber'=>'Plumbers','plumbingservice'=>'Plumbers',
                'generalcontractor'=>'Builders','constructioncompany'=>'Builders',
            ];
            $niche = 'Unclassified';
            foreach ($schemaTypes as $schemaType) {
                $typeKey = strtolower(preg_replace('/[^a-z]/i', '', (string)$schemaType));
                if (isset($industryMap[$typeKey])) { $niche = $industryMap[$typeKey]; break; }
            }
            $emails = array_values(array_unique($scan['contacts']['emails'] ?? []));
            $phones = array_values(array_unique($scan['contacts']['phones'] ?? []));
            $email = (string)($emails[0] ?? '');
            $phone = (string)($phones[0] ?? '');
            $address = (string)($addresses[0] ?? '');
            $headings = $scan['all_headings'] ?? [];
            $mainKeyword = trim((string)($home['h1'][0] ?? $home['title'] ?? ''));
            $issues = [];
            if (empty($home['title'])) $issues[] = 'Homepage title missing';
            if (empty($home['description'])) $issues[] = 'Homepage meta description missing';
            if (empty($home['canonical'])) $issues[] = 'Homepage canonical missing';
            $missingAlt = 0;
            foreach ($scan['pages'] as $page) foreach (($page['images'] ?? []) as $image) if (trim((string)($image['alt'] ?? '')) === '') $missingAlt++;
            if ($missingAlt) $issues[] = $missingAlt . ' images missing ALT text';
            $seoProblem = $issues ? implode('; ', $issues) : 'No major basic on-page issue detected in this scan';
            $cms = $home['cms']['label'] ?? 'Unknown / Not enough evidence';
            $notes = "Added from Website Research.\nResearch ID: " . $id . "\nScanned pages: " . count($scan['pages']) . "\nWebsite title: " . (string)($home['title'] ?? 'Not Found') . "\nMeta description: " . (string)($home['description'] ?? 'Not Found') . "\nIndustry evidence: " . implode(', ', array_unique($schemaTypes)) . "\nCMS / platform: " . $cms . "\nBusiness address: " . ($address ?: 'Not found') . "\nWhatsApp: " . implode(', ', $scan['contacts']['whatsapp'] ?? []) . "\nSocial profiles: " . implode(', ', $scan['contacts']['social'] ?? []);
            foreach ($leads as $existing) {
                if (($website !== '' && $normalise($existing['website'] ?? '') === $normalise($website)) ||
                    ($email !== '' && strtolower((string)($existing['email'] ?? '')) === strtolower($email))) {
                    wr_json(['ok'=>true,'exists'=>true,'lead_id'=>(string)($existing['id'] ?? ''),'message'=>'This website or email is already in the Lead Database.']);
                }
            }
            $lead = [
                'id'=>'LD-'.gmdate('ymd').'-'.strtoupper(bin2hex(random_bytes(3))),
                'business_name'=>$businessName,'niche'=>$niche,'city'=>$address,'website'=>$website,
                'email'=>$email,'phone'=>$phone,'google_maps'=>'','main_keyword'=>$mainKeyword,
                'seo_problem'=>$seoProblem,'status'=>'new','notes'=>$notes,
                'research_report_id'=>$id,'created_at'=>gmdate('c'),'updated_at'=>gmdate('c')
            ];
            $leads[] = $lead;
            if (!write_json('acquisition_leads.json', $leads)) throw new RuntimeException('Could not save the lead. Check private storage permissions.');
            wr_json(['ok'=>true,'exists'=>false,'lead_id'=>$lead['id'],'message'=>'Website added to the Lead Database.']);
        }
        if ($action==='status') wr_json(['ok'=>true,'status'=>$scan['status'],'done'=>count($scan['pages']),'queued'=>count($scan['queue']),'report'=>$scan['status']==='complete'?$scan:null]);
        if ($scan['status']==='complete') wr_json(['ok'=>true,'status'=>'complete','done'=>count($scan['pages']),'report'=>$scan]);
        if (empty($scan['robots_checked'])) {
            $robotsUrl=(string)parse_url($scan['url'],PHP_URL_SCHEME).'://'.$scan['host'].'/robots.txt';
            try {
                $rf=wr_fetch($robotsUrl,3); $scan['robots_checked']=true; $scan['robots_status']=$rf['status'];
                $groups=[]; $agents=[]; $rules=[]; $sitemaps=[];
                $flushGroup=static function() use (&$groups,&$agents,&$rules): void { if($agents)$groups[]=['agents'=>$agents,'rules'=>$rules]; $agents=[];$rules=[]; };
                foreach(preg_split('/\r?\n/',$rf['body']) as $line){
                    $line=trim(preg_replace('/#.*$/','',$line)); if($line==='')continue;
                    if(preg_match('/^Sitemap:\s*(\S+)/i',$line,$m)){$sitemaps[]=$m[1];continue;}
                    if(preg_match('/^User-agent:\s*(\S+)/i',$line,$m)){if($rules)$flushGroup();$agents[]=strtolower($m[1]);continue;}
                    if(preg_match('/^(Disallow|Allow):\s*(.*)$/i',$line,$m)&&$agents&&trim($m[2])!=='')$rules[]=['rule'=>strtolower($m[1]),'path'=>trim($m[2])];
                }
                $flushGroup();
                $allowed=[];
                foreach($groups as $group){if(in_array('*',$group['agents'],true)||in_array('grabuildwebsiteresearchbot',$group['agents'],true))$allowed=array_merge($allowed,$group['rules']);}
                $scan['robots_rules']=$allowed; $scan['robots']=$rf['status']===200?'Checked':'Not available (HTTP '.$rf['status'].')'; $scan['robots_block_all']=$rf['status']>=500;
                $scan['sitemap_urls']=array_slice($sitemaps,0,1);
            } catch(Throwable $e){$scan['robots_checked']=true;$scan['robots']='Could not retrieve';$scan['robots_rules']=[];$scan['robots_block_all']=true;}
            if (!$scan['sitemap_urls']) $scan['sitemap_urls']=[(string)parse_url($scan['url'],PHP_URL_SCHEME).'://'.$scan['host'].'/sitemap.xml'];
            foreach(array_slice($scan['sitemap_urls'],0,1) as $sm) {
                $smu=wr_normalise_url($sm); if(!$smu||!wr_same_host($smu,$scan['host']))continue;
                try {
                    $sitemapPages=wr_sitemap_urls($smu,$scan['host']);
                    usort($sitemapPages,static fn($a,$b)=>wr_priority($a)<=>wr_priority($b));
                    foreach($sitemapPages as $u) {
                        $scan['sitemap_pages'][]=$u;
                        if(!isset($scan['seen'][wr_seen_key($u)])&&count($scan['seen'])<150){$scan['seen'][wr_seen_key($u)]=true;$scan['queue'][]=$u;}
                    }
                } catch(Throwable $e) {}
            }
        }
        $batch=0; $maxPages=50;
        while($scan['queue']&&$batch<2&&count($scan['pages'])<$maxPages){
            usort($scan['queue'],static fn($a,$b)=>wr_priority($a)<=>wr_priority($b));
            $target=array_shift($scan['queue']); $batch++;
            if(!wr_same_host($target,$scan['host']))continue;
            if(!empty($scan['robots_block_all'])){$scan['errors'][]=['url'=>$target,'error'=>'Crawl stopped because robots.txt could not be checked safely.'];continue;}
            $path=(string)parse_url($target,PHP_URL_PATH);
            $bestRule = null;
            foreach ($scan['robots_rules'] ?? [] as $rule) {
                $pattern = preg_quote($rule['path'], '~');
                $pattern = str_replace('\\*', '.*', $pattern);
                if ($rule['path'] !== '' && preg_match('~^' . $pattern . '~', $path) &&
                    ($bestRule === null || strlen($rule['path']) > strlen($bestRule['path']) ||
                    (strlen($rule['path']) === strlen($bestRule['path']) && $rule['rule'] === 'allow'))) {
                    $bestRule = $rule;
                }
            }
            $blocked = $bestRule !== null && $bestRule['rule'] === 'disallow';
            if($blocked){$scan['errors'][]=['url'=>$target,'error'=>'Blocked by robots.txt'];continue;}
            try {
                $f=wr_fetch($target,4);
                $page=['requested_url'=>$target,'url'=>$f['url'],'redirected'=>($target!==$f['url']),'status'=>$f['status'],'type'=>$f['type'],'ttfb_ms'=>$f['ttfb'],'load_ms'=>$f['total'],'bytes'=>$f['bytes'],'headers'=>$f['headers']];
                if($f['status']>=200&&$f['status']<300&&stripos($f['type'],'html')!==false){
                    $d=wr_html_data($f,$scan['host']); $page=array_merge($page,$d);
                    if(!empty($d['canonical'])&&wr_same_host($d['canonical'],$scan['host'])){
                        $canonicalKey=wr_seen_key($d['canonical']);
                        $scan['seen'][$canonicalKey]=true;
                        $scan['queue']=array_values(array_filter($scan['queue'],static fn($queuedUrl)=>wr_seen_key($queuedUrl)!==$canonicalKey));
                    }
                    foreach($d['links'] as $l){$u=$l['url'];if(wr_same_host($u,$scan['host'])){$scan['internal_discovered'][wr_seen_key($u)]=true;if(!isset($scan['seen'][wr_seen_key($u)])&&count($scan['seen'])<150){$scan['seen'][wr_seen_key($u)]=true;$scan['queue'][]=$u;}}else{$scan['external_links'][$u]=true;}}
                    foreach(['emails','phones','social','whatsapp'] as $k)$scan['contacts'][$k]=array_values(array_unique(array_merge($scan['contacts'][$k],$d[$k])));
                    $scan['all_headings']=array_merge($scan['all_headings'],$d['headings']);
                    $scan['all_text'].=' '.$d['text'];
                }
                $scan['pages'][]=$page;
            } catch(Throwable $e){$scan['errors'][]=['url'=>$target,'error'=>$e->getMessage()];}
        }
        if (!$scan['queue']||count($scan['pages'])>=50) {
            $scan['status']='complete';
        }
        wr_save_scan($id,$scan);
        wr_json(['ok'=>true,'status'=>$scan['status'],'done'=>count($scan['pages']),'queued'=>count($scan['queue']),'report'=>$scan['status']==='complete'?$scan:null]);
    }
    throw new RuntimeException('Unknown action.');
} catch(Throwable $e) { wr_json(['ok'=>false,'error'=>$e->getMessage()],400); }
