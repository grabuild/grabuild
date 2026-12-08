<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function wr_json(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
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
            $next = $headers['location'];
            if (str_starts_with($next, '/')) $next = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '') . $next;
            elseif (!preg_match('~^https?://~i', $next)) $next = dirname($current) . '/' . $next;
            $safe = wr_normalise_url($next);
            if (!$safe) throw new RuntimeException('Redirect target was blocked by URL safety checks.');
            if (strtolower((string)parse_url($safe, PHP_URL_HOST)) !== $originHost) throw new RuntimeException('Cross-domain redirects are not followed by this scanner.');
            $current = $safe; continue;
        }
        return ['url'=>$current,'status'=>$status,'headers'=>$headers,'body'=>$body,'type'=>$type,'ttfb'=>round($ttfb*1000,1),'total'=>round($total*1000,1),'bytes'=>strlen($body)];
    }
    throw new RuntimeException('Redirect handling failed.');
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
function wr_same_host(string $url, string $host): bool { return strtolower((string)parse_url($url, PHP_URL_HOST)) === strtolower($host); }
function wr_priority(string $url): int {
    $p = strtolower((string)parse_url($url, PHP_URL_PATH));
    if ($p === '/' || $p === '') return 0;
    foreach (['about','who-we-are','company'] as $s) if (str_contains($p,$s)) return 1;
    foreach (['service','what-we-do','solution'] as $s) if (str_contains($p,$s)) return 2;
    foreach (['contact','get-in-touch'] as $s) if (str_contains($p,$s)) return 3;
    foreach (['blog','article','news','insight'] as $s) if (str_contains($p,$s)) return 4;
    return 5;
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
    $social=[]; foreach($links as $l) if(preg_match('~(facebook\.com|instagram\.com|linkedin\.com|x\.com|twitter\.com|youtube\.com|tiktok\.com)~i',$l['url']))$social[]=$l['url'];
    $main=$val('//main'); $h1=[]; foreach($headings as $h)if($h['tag']==='h1')$h1[]=$h['text'];
    return ['title'=>$title,'description'=>$meta['description']??'','meta'=>$meta,'headings'=>$headings,'h1'=>$h1,'canonical'=>$canonical,'robots_meta'=>$meta['robots']??'','images'=>$images,'links'=>$links,'schema'=>$schema,'schema_info'=>$schemaInfo,'text'=>substr($text,0,30000),'emails'=>array_values(array_unique($emails)),'phones'=>array_values(array_unique($phones)),'social'=>array_values(array_unique($social)),'word_count'=>str_word_count(strip_tags($text)),'main_text'=>$main,'technology'=>['wordpress'=>(stripos($html,'wp-content')!==false||stripos($html,'wp-includes')!==false),'shopify'=>(stripos($html,'cdn.shopify.com')!==false),'wix'=>(stripos($html,'wixstatic.com')!==false),'webflow'=>(stripos($html,'webflow.js')!==false),'react'=>(stripos($html,'react')!==false||stripos($html,'__NEXT_DATA__')!==false),'nextjs'=>(stripos($html,'__NEXT_DATA__')!==false),'gtm'=>(stripos($html,'googletagmanager.com')!==false),'ga4'=>(stripos($html,'gtag/js')!==false||stripos($html,'google-analytics.com')!==false),'gtm_id'=>($meta['google-site-verification']??'')]];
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
        $scan=['id'=>$id,'url'=>$url,'host'=>strtolower($p['host']),'created_at'=>gmdate('c'),'status'=>'running','queue'=>[$url],'seen'=>[$url=>true],'pages'=>[],'errors'=>[],'robots'=>'Not checked','sitemap_urls'=>[],'contacts'=>['emails'=>[],'phones'=>[],'social'=>[]],'external_links'=>[],'all_headings'=>[],'all_text'=>'','dns'=>[]];
        foreach(['A'=>DNS_A,'AAAA'=>DNS_AAAA,'MX'=>DNS_MX,'NS'=>DNS_NS,'TXT'=>DNS_TXT] as $label=>$type) if(function_exists('dns_get_record')){$r=@dns_get_record($scan['host'],$type);$scan['dns'][$label]=is_array($r)?array_slice($r,0,12):[];}
        wr_save_scan($id,$scan);
        wr_json(['ok'=>true,'id'=>$id,'message'=>'Scan started.']);
    }
    if ($action==='step' || $action==='status') {
        $id=(string)($_POST['id']??''); $scan=wr_load_scan($id);
        if (!$scan) throw new RuntimeException('Scan not found or expired.');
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
                $scan['robots_rules']=$allowed; $scan['robots']=$rf['status']===200?'Checked':'Not available (HTTP '.$rf['status'].')';
                $scan['sitemap_urls']=array_slice($sitemaps,0,5);
            } catch(Throwable $e){$scan['robots_checked']=true;$scan['robots']='Could not retrieve';$scan['robots_rules']=[];}
            if (!$scan['sitemap_urls']) $scan['sitemap_urls']=[(string)parse_url($scan['url'],PHP_URL_SCHEME).'://'.$scan['host'].'/sitemap.xml'];
            foreach(array_slice($scan['sitemap_urls'],0,2) as $sm) {
                $smu=wr_normalise_url($sm); if(!$smu||!wr_same_host($smu,$scan['host']))continue;
                try{$sf=wr_fetch($smu,4);if($sf['status']===200){$xml=@simplexml_load_string($sf['body']);if($xml){$locs=$xml->xpath('//*[local-name()="loc"]');foreach($locs?:[] as $loc){$u=wr_absolute($smu,(string)$loc);if($u&&wr_same_host($u,$scan['host'])&&!isset($scan['seen'][$u])){$scan['seen'][$u]=true;$scan['queue'][]=$u;}}}}}catch(Throwable $e){}
            }
        }
        $batch=0; $maxPages=50;
        while($scan['queue']&&$batch<3&&count($scan['pages'])<$maxPages){
            usort($scan['queue'],static fn($a,$b)=>wr_priority($a)<=>wr_priority($b));
            $target=array_shift($scan['queue']); $batch++;
            if(!wr_same_host($target,$scan['host']))continue;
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
                $f=wr_fetch($target,5);
                $page=['requested_url'=>$target,'url'=>$f['url'],'redirected'=>($target!==$f['url']),'status'=>$f['status'],'type'=>$f['type'],'ttfb_ms'=>$f['ttfb'],'load_ms'=>$f['total'],'bytes'=>$f['bytes'],'headers'=>$f['headers']];
                if($f['status']>=200&&$f['status']<300&&stripos($f['type'],'html')!==false){
                    $d=wr_html_data($f,$scan['host']); $page=array_merge($page,$d);
                    foreach($d['links'] as $l){$u=$l['url'];if(wr_same_host($u,$scan['host'])){if(!isset($scan['seen'][$u])&&count($scan['seen'])<600){$scan['seen'][$u]=true;$scan['queue'][]=$u;}}else{$scan['external_links'][$u]=true;}}
                    foreach(['emails','phones','social'] as $k)$scan['contacts'][$k]=array_values(array_unique(array_merge($scan['contacts'][$k],$d[$k])));
                    $scan['all_headings']=array_merge($scan['all_headings'],$d['headings']);
                    $scan['all_text'].=' '.$d['text'];
                }
                $scan['pages'][]=$page;
            } catch(Throwable $e){$scan['errors'][]=['url'=>$target,'error'=>$e->getMessage()];}
        }
        if (!$scan['queue']||count($scan['pages'])>=50) {
            $scan['status']='complete';
            if (empty($scan['saved_to_history'])) {
                $history=read_json('website_research_reports.json',[]);
                array_unshift($history,['id'=>$id,'url'=>$scan['url'],'created_at'=>$scan['created_at'],'page_count'=>count($scan['pages']),'status'=>'complete']);
                $history=array_slice($history,0,30);
                write_json('website_research_reports.json',$history);
                $scan['saved_to_history']=true;
            }
        }
        wr_save_scan($id,$scan);
        wr_json(['ok'=>true,'status'=>$scan['status'],'done'=>count($scan['pages']),'queued'=>count($scan['queue']),'report'=>$scan['status']==='complete'?$scan:null]);
    }
    throw new RuntimeException('Unknown action.');
} catch(Throwable $e) { wr_json(['ok'=>false,'error'=>$e->getMessage()],400); }
))$pattern=substr($pattern,0,-2).'
            if($blocked){$scan['errors'][]=['url'=>$target,'error'=>'Blocked by robots.txt'];continue;}
            try {
                $f=wr_fetch($target,8);
                $page=['requested_url'=>$target,'url'=>$f['url'],'redirected'=>($target!==$f['url']),'status'=>$f['status'],'type'=>$f['type'],'ttfb_ms'=>$f['ttfb'],'load_ms'=>$f['total'],'bytes'=>$f['bytes'],'headers'=>$f['headers']];
                if($f['status']>=200&&$f['status']<300&&stripos($f['type'],'html')!==false){
                    $d=wr_html_data($f,$scan['host']); $page=array_merge($page,$d);
                    foreach($d['links'] as $l){$u=$l['url'];if(wr_same_host($u,$scan['host'])){if(!isset($scan['seen'][$u])&&count($scan['seen'])<600){$scan['seen'][$u]=true;$scan['queue'][]=$u;}}else{$scan['external_links'][$u]=true;}}
                    foreach(['emails','phones','social'] as $k)$scan['contacts'][$k]=array_values(array_unique(array_merge($scan['contacts'][$k],$d[$k])));
                    $scan['all_headings']=array_merge($scan['all_headings'],$d['headings']);
                    $scan['all_text'].=' '.$d['text'];
                }
                $scan['pages'][]=$page;
            } catch(Throwable $e){$scan['errors'][]=['url'=>$target,'error'=>$e->getMessage()];}
        }
        if (!$scan['queue']||count($scan['pages'])>=50) {
            $scan['status']='complete';
            if (empty($scan['saved_to_history'])) {
                $history=read_json('website_research_reports.json',[]);
                array_unshift($history,['id'=>$id,'url'=>$scan['url'],'created_at'=>$scan['created_at'],'page_count'=>count($scan['pages']),'status'=>'complete']);
                $history=array_slice($history,0,30);
                write_json('website_research_reports.json',$history);
                $scan['saved_to_history']=true;
            }
        }
        wr_save_scan($id,$scan);
        wr_json(['ok'=>true,'status'=>$scan['status'],'done'=>count($scan['pages']),'queued'=>count($scan['queue']),'report'=>$scan['status']==='complete'?$scan:null]);
    }
    throw new RuntimeException('Unknown action.');
} catch(Throwable $e) { wr_json(['ok'=>false,'error'=>$e->getMessage()],400); }
;if($rule['path']!==''&&preg_match('~^'.$pattern.'~',$path)&&($bestRule===null||strlen($rule['path'])>strlen($bestRule['path'])||(strlen($rule['path'])===strlen($bestRule['path'])&&$rule['rule']==='allow')))$bestRule=$rule;}$blocked=$bestRule!==null&&$bestRule['rule']==='disallow';
            if($blocked){$scan['errors'][]=['url'=>$target,'error'=>'Blocked by robots.txt'];continue;}
            try {
                $f=wr_fetch($target,8);
                $page=['requested_url'=>$target,'url'=>$f['url'],'redirected'=>($target!==$f['url']),'status'=>$f['status'],'type'=>$f['type'],'ttfb_ms'=>$f['ttfb'],'load_ms'=>$f['total'],'bytes'=>$f['bytes'],'headers'=>$f['headers']];
                if($f['status']>=200&&$f['status']<300&&stripos($f['type'],'html')!==false){
                    $d=wr_html_data($f,$scan['host']); $page=array_merge($page,$d);
                    foreach($d['links'] as $l){$u=$l['url'];if(wr_same_host($u,$scan['host'])){if(!isset($scan['seen'][$u])&&count($scan['seen'])<600){$scan['seen'][$u]=true;$scan['queue'][]=$u;}}else{$scan['external_links'][$u]=true;}}
                    foreach(['emails','phones','social'] as $k)$scan['contacts'][$k]=array_values(array_unique(array_merge($scan['contacts'][$k],$d[$k])));
                    $scan['all_headings']=array_merge($scan['all_headings'],$d['headings']);
                    $scan['all_text'].=' '.$d['text'];
                }
                $scan['pages'][]=$page;
            } catch(Throwable $e){$scan['errors'][]=['url'=>$target,'error'=>$e->getMessage()];}
        }
        if (!$scan['queue']||count($scan['pages'])>=50) {
            $scan['status']='complete';
            if (empty($scan['saved_to_history'])) {
                $history=read_json('website_research_reports.json',[]);
                array_unshift($history,['id'=>$id,'url'=>$scan['url'],'created_at'=>$scan['created_at'],'page_count'=>count($scan['pages']),'status'=>'complete']);
                $history=array_slice($history,0,30);
                write_json('website_research_reports.json',$history);
                $scan['saved_to_history']=true;
            }
        }
        wr_save_scan($id,$scan);
        wr_json(['ok'=>true,'status'=>$scan['status'],'done'=>count($scan['pages']),'queued'=>count($scan['queue']),'report'=>$scan['status']==='complete'?$scan:null]);
    }
    throw new RuntimeException('Unknown action.');
} catch(Throwable $e) { wr_json(['ok'=>false,'error'=>$e->getMessage()],400); }
