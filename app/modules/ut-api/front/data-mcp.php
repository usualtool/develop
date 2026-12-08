<?php
declare(strict_types=1);
namespace Controller\Ut_api\Front;
class Data_mcp{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        global $config,$_modpath_,$_form_;
        if(!isset($config) || !is_array($config) || !$config){
            $config=class_exists('usualtool\\Lib\\Inc') ? \usualtool\Lib\Inc::GetConfig() : [];
        }
        $CONFIG = [
            // MCP 客户端访问令牌（Authorization: Bearer <token> 或 ?token=<token>）
            'token'           => md5((string)($config['UTCODE'] ?? '')),
            'utcode'          => (string)($config['UTCODE'] ?? ''),
            'allowed_origins' => [],
            'max_body'        => 4194304,
            'pages'           => [
                'data-work' => [
                    'title' => '数据',
                    'desc'  => '获取数据概况（磁盘 / MySQL / 错误日志）',
                ],
            ],
            'server_name'     => 'ut-api-data',
            'server_version'  => '4.6.0',
        ];
        @file_put_contents(dirname(__DIR__, 4).'/log/mcp-trace.log', date('c').' '.json_encode([
            'method'   => $_SERVER['REQUEST_METHOD'] ?? '',
            'uri'      => $_SERVER['REQUEST_URI'] ?? '',
            'get'      => $_GET,
            'accept'   => $_SERVER['HTTP_ACCEPT'] ?? '',
            'ua'       => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'script'   => $_SERVER['SCRIPT_NAME'] ?? '',
            'docroot'  => $_SERVER['DOCUMENT_ROOT'] ?? '',
            'cfg_n'    => is_array($config ?? null) ? count($config) : -1,
            'utcode'   => is_array($config ?? null) ? (string) ($config['UTCODE'] ?? '') : 'NOCFG',
            'data_cls' => class_exists('usualtool\\Lib\\Data') ? 1 : 0,
            'mod'      => $_modpath_ ?? '',
            'form'     => $_form_ ?? '',
            'regc_n'   => class_exists('usualtool\\Lib\\Inc') ? count((array) \usualtool\Lib\Inc::GetConfig()) : -1,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL, FILE_APPEND);
        error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED);
        @ini_set('display_errors', '0');
        @ini_set('log_errors', '1');
        @ini_set('html_errors', '0');
        @ini_set('zlib.output_compression', '0');
        @ini_set('implicit_flush', '0');
        ob_start();
        $GLOBALS['__ut_responded'] = false;
        set_error_handler(static function (int $no, string $str, string $file, int $line) {
            if (!(error_reporting() & $no)) {
                return false;
            }
            throw new \ErrorException($str, 0, $no, $file, $line);
        });
        register_shutdown_function(static function () {
            $err = error_get_last();
            $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
            $isFatal = ($err !== null && in_array($err['type'], $fatal, true));
            if ($GLOBALS['__ut_responded']) {
                return;
            }
            $buffered = '';
            while (ob_get_level() > 0) {
                $buffered = (string) ob_get_clean() . $buffered;
            }
            $buffered = trim($buffered);
            if (!$isFatal && $buffered !== '') {
                $decoded = json_decode($buffered, true);
                $message = (is_array($decoded) && isset($decoded[0]['error'])) ? (string) $decoded[0]['error'] : '';
                if ($message !== '') {
                    if (!headers_sent()) {
                        http_response_code(200);
                        header('Content-Type: application/json; charset=utf-8');
                    }
                    echo json_encode(
                        ['jsonrpc' => '2.0', 'id' => ($GLOBALS['__ut_req_id'] ?? null), 'error' => ['code' => -32603, 'message' => $message]],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    $GLOBALS['__ut_responded'] = true;
                    return;
                }
            }
            if (!$isFatal) {
                return;
            }
            error_log('[UT-MCP] fatal: ' . $err['message'] . ' @ ' . $err['file'] . ':' . $err['line']);
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(
                ['jsonrpc' => '2.0', 'id' => ($GLOBALS['__ut_req_id'] ?? null), 'error' => ['code' => -32603, 'message' => 'PHP fatal: ' . $err['message']]],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            $GLOBALS['__ut_responded'] = true;
        });
        function ut_discard_buffer(): void{
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
        }
        function ut_json($payload): string{
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                $json = '{"jsonrpc":"2.0","id":null,"error":{"code":-32603,"message":"json_encode failed"}}';
            }
            return $json;
        }
        function ut_to_utf8(string $text): string{
            if ($text === '') {
                return $text;
            }
            if (function_exists('mb_check_encoding') && !mb_check_encoding($text, 'UTF-8')) {
                return mb_convert_encoding($text, 'UTF-8', 'GB18030');
            }
            return $text;
        }
        function ut_is_list(array $value): bool{
            if ($value === []) {
                return true;
            }
            return array_keys($value) === range(0, count($value) - 1);
        }
        function ut_respond_json(int $status, $payload): void{
            ut_discard_buffer();
            if (!headers_sent()) {
                http_response_code($status);
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
            }
            $body = ut_json($payload);
            if (!headers_sent()) {
                header('Content-Length: ' . strlen($body));
            }
            echo $body;
            $GLOBALS['__ut_responded'] = true;
        }
        function ut_respond_text(int $status, string $text): void{
            ut_discard_buffer();
            if (!headers_sent()) {
                http_response_code($status);
                header('Content-Type: text/plain; charset=utf-8');
                header('Cache-Control: no-store');
                header('Content-Length: ' . strlen($text));
            }
            echo $text;
            $GLOBALS['__ut_responded'] = true;
        }
        function ut_respond_empty(int $status): void{
            ut_discard_buffer();
            if (!headers_sent()) {
                http_response_code($status);
                header('Content-Length: 0');
            }
            $GLOBALS['__ut_responded'] = true;
        }
        function ut_apply_cors(array $CONFIG): void{
            $origin  = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
            $allowed = isset($CONFIG['allowed_origins']) && is_array($CONFIG['allowed_origins'])
                ? $CONFIG['allowed_origins'] : [];
            if ($origin === '') {
                return;
            }
            if ($allowed === [] || in_array($origin, $allowed, true)) {
                header('Access-Control-Allow-Origin: ' . $origin);
                header('Vary: Origin');
                header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
                header('Access-Control-Allow-Headers: Content-Type, Authorization, X-UT-Token, Mcp-Session-Id, Accept, Last-Event-ID');
                header('Access-Control-Max-Age: 86400');
            }
        }
        function ut_origin_rejected(array $CONFIG): bool{
            $allowed = isset($CONFIG['allowed_origins']) && is_array($CONFIG['allowed_origins'])
                ? $CONFIG['allowed_origins'] : [];
            if ($allowed === []) {
                return false;
            }
            $origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
            if ($origin === '') {
                return false;
            }
            return !in_array($origin, $allowed, true);
        }
        function ut_request_token(&$via = null): string{
            foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
                if (!empty($_SERVER[$key]) && is_string($_SERVER[$key])) {
                    $value = trim($_SERVER[$key]);
                    if (strncasecmp($value, 'Bearer ', 7) === 0) {
                        $via = 'authorization';
                        return trim(substr($value, 7));
                    }
                    if ($value !== '') {
                        $via = 'authorization';
                        return $value;
                    }
                }
            }
            foreach (['HTTP_X_UT_TOKEN', 'HTTP_X_AUTH_TOKEN'] as $key) {
                if (!empty($_SERVER[$key]) && is_string($_SERVER[$key])) {
                    $via = 'header';
                    return trim($_SERVER[$key]);
                }
            }
            if (function_exists('getallheaders')) {
                $all = getallheaders();
                if (is_array($all)) {
                    foreach ($all as $key => $value) {
                        if (!is_string($value)) {
                            continue;
                        }
                        $lower = strtolower((string) $key);
                        if ($lower === 'authorization') {
                            $value = trim($value);
                            if (strncasecmp($value, 'Bearer ', 7) === 0) {
                                $via = 'getallheaders';
                                return trim(substr($value, 7));
                            }
                            if ($value !== '') {
                                $via = 'getallheaders';
                                return $value;
                            }
                        }
                        if ($lower === 'x-ut-token' || $lower === 'x-auth-token') {
                            $via = 'getallheaders';
                            return trim($value);
                        }
                    }
                }
            }
            if (isset($_GET['token']) && is_string($_GET['token'])) {
                $via = 'query';
                return trim($_GET['token']);
            }
            return '';
        }
        function ut_authorized(array $CONFIG): bool{
            $expected = isset($CONFIG['token']) ? (string) $CONFIG['token'] : '';
            if ($expected === '') {
                return true;
            }
            $actual = ut_request_token();
            if ($actual === '') {
                return false;
            }
            return hash_equals($expected, $actual);
        }
        function ut_front_pages(): array{
            $pages = [];
            $self  = basename(__FILE__);
            foreach (scandir(__DIR__) ?: [] as $name) {
                if (substr($name, -4) !== '.php' || $name === 'data-verify.php' || $name === $self) {
                    continue;
                }
                $pages[] = substr($name, 0, -4);
            }
            sort($pages);
            return $pages;
        }
        function ut_gate(array $CONFIG): bool{
            global $config;
            ut_apply_cors($CONFIG);
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            if ($method === 'OPTIONS') {
                ut_respond_empty(204);
                return false;
            }
            if (!isset($config) || !is_array($config) || !isset($config['UTCODE']) || (string)$config['UTCODE'] === ''
                || !class_exists('usualtool\\Lib\\Data')) {
                $utWhy = [];
                if (!isset($config) || !is_array($config)) {
                    $utWhy[] = 'config未加载';
                } elseif (empty($config['UTCODE'])) {
                    $utWhy[] = 'UTCODE为空';
                }
                if (!class_exists('usualtool\\Lib\\Data')) {
                    $utWhy[] = 'Data类未加载';
                }
                ut_respond_json(500, [
                    'error' => 'MCP未运行在UT框架环境中',
                    'hint'  => '缺失项: ' . implode(' / ', $utWhy) . '；config来源: ' . ($GLOBALS['__ut_cfg_src'] ?? 'none'),
                ]);
                return false;
            }
            if ($method === 'GET' && isset($_GET['health'])) {
                ut_respond_json(200, [
                    'ok'      => true,
                    'server'  => (string) $CONFIG['server_name'],
                    'version' => (string) $CONFIG['server_version'],
                    'php'     => PHP_VERSION,
                    'framework' => 'UT $config 已加载',
                    'utcode_warning' => $CONFIG['utcode'] === '0' ? 'UTCODE 为默认值 0，存在安全风险，请在 .ut.config 中设置 UTCODE 后重新生效' : '',
                    'time'    => gmdate('Y-m-d H:i:s') . 'Z',
                ]);
                return false;
            }
            if (ut_origin_rejected($CONFIG)) {
                ut_respond_json(403, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32002, 'message' => 'Origin not allowed']]);
                return false;
            }
            if (!ut_authorized($CONFIG)) {
                header('WWW-Authenticate: Bearer realm="ut-mcp"');
                ut_respond_json(401, [
                    'jsonrpc' => '2.0',
                    'id'      => null,
                    'error'   => ['code' => -32001, 'message' => 'Unauthorized：请在 Authorization: Bearer <token> 头或 ?token= 参数中提供访问令牌'],
                ]);
                return false;
            }
            return true;
        }
        function ut_parse_body(array $CONFIG){
            $maxBody = (int) $CONFIG['max_body'];
            $length  = 0;
            if (isset($_SERVER['CONTENT_LENGTH']) && is_numeric($_SERVER['CONTENT_LENGTH'])) {
                $length = (int) $_SERVER['CONTENT_LENGTH'];
            }
            if ($maxBody > 0 && $length > $maxBody) {
                ut_respond_json(413, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32600, 'message' => '请求体超过 ' . $maxBody . ' 字节']]);
                return false;
            }
            $raw = file_get_contents('php://input');
            if ($raw === false || $raw === '') {
                ut_respond_json(400, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'Parse error: empty request body']]);
                return false;
            }
            $parsed = json_decode($raw, true);
            if (!is_array($parsed)) {
                ut_respond_json(400, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'Parse error: invalid JSON']]);
                return false;
            }
            return ut_is_list($parsed) ? $parsed : [$parsed];
        }
        function ut_sign_headers(): void{
            if (!class_exists('usualtool\\Lib\\Data') || !class_exists('usualtool\\Lib\\Inc')) {
                return;
            }
            try {
                $res = \usualtool\Lib\Data::QueryData('cms_api_app', 'appid,appsecret,bindip', 'appid=? and status=1', '', '1', array('mcp'));
            } catch (\Throwable $e) {
                error_log('[UT-MCP] sign headers: ' . $e->getMessage());
                return;
            }
            if (!isset($res['querydata']) || !is_array($res['querydata']) || count($res['querydata']) === 0) {
                try {
                    $res = \usualtool\Lib\Data::QueryData('cms_api_app', 'appid,appsecret,bindip', 'status=1', '', '50');
                } catch (\Throwable $e) {
                    error_log('[UT-MCP] sign headers: ' . $e->getMessage());
                    return;
                }
            }
            $rows = isset($res['querydata']) && is_array($res['querydata']) ? $res['querydata'] : [];
            $ip = (string) \usualtool\Lib\Inc::GetIp();
            foreach ($rows as $row) {
                $appid = trim((string) ($row['appid'] ?? ''));
                $secret = trim((string) ($row['appsecret'] ?? ''));
                if ($appid === '' || $secret === '') {
                    continue;
                }
                $bind = trim((string) ($row['bindip'] ?? ''));
                if ($bind !== '') {
                    $ips = array_map('trim', explode(',', $bind));
                    if (!in_array($ip, $ips, true)) {
                        continue;
                    }
                }
                $t = time();
                $nonce = bin2hex(random_bytes(8));
                $issued = \usualtool\Lib\Data::InsertData('cms_api_nonce', array(
                    'appid'  => $appid,
                    'nonce'  => $nonce,
                    'addtime' => date('Y-m-d H:i:s', $t),
                    'ip'     => $ip,
                    'usetime' => null,
                ));
                if (!$issued) {
                    continue;
                }
                $_SERVER['HTTP_APPID'] = $appid;
                $_SERVER['HTTP_NONCE'] = $nonce;
                $_SERVER['HTTP_TIME'] = (string) $t;
                $_SERVER['HTTP_SIGN'] = md5($secret . $t . $nonce);
                return;
            }
        }
        function ut_bridge_headers(): void{
            global $config;
            $timeStr = date('Y-m-d H:i:s');
            $_SERVER['HTTP_TIME']    = $timeStr;
            $_SERVER['HTTP_TOKEN']   = md5(md5((string) $config['UTCODE']) . (string) strtotime($timeStr));
            $_SERVER['HTTP_REFERER'] = (string) $config['APPURL'];
            if (!empty($_SERVER['HTTP_APPID']) && !empty($_SERVER['HTTP_NONCE']) && !empty($_SERVER['HTTP_SIGN'])) {
                return;
            }
            ut_sign_headers();
        }
        function ut_ip_whitelist(): bool{
            $file = dirname(__DIR__, 4) . '/log/mcp-whiteip.log';
            $ip = class_exists('usualtool\\Lib\\Inc')
                ? (string) \usualtool\Lib\Inc::GetIp()
                : (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            if (!is_file($file)) {
                @mkdir(dirname($file), 0755, true);
                @file_put_contents(
                    $file,
                    "# MCP 白名单 IP，半角逗号分割（# 开头为注释，可换行书写）\n" . $ip . "\n"
                );
            }
            $raw = (string) @file_get_contents($file);
            $raw = str_replace(array("\r", "\n"), ',', $raw);
            $allowed = array();
            foreach (explode(',', $raw) as $item) {
                $item = trim($item);
                if ($item === '' || $item[0] === '#') {
                    continue;
                }
                $allowed[] = $item;
            }
            if (in_array($ip, $allowed, true)) {
                return true;
            }
            ut_respond_json(403, [
                'jsonrpc' => '2.0',
                'id'      => null,
                'error'   => [
                    'code'    => -32002,
                    'message' => 'IP not allowed: ' . $ip . '（仅 log/mcp-whiteip.log 白名单内的 IP 可访问，格式：半角逗号分割）',
                ],
            ]);
            return false;
        }
        function ut_fetch(array $CONFIG, string $page, string $postData = ''): string{
            $page = trim($page);
            if ($page === '') {
                throw new \InvalidArgumentException('page 参数不能为空');
            }
            if (!preg_match('/^[A-Za-z0-9\-]+$/', $page)) {
                throw new \InvalidArgumentException('page 参数含非法字符: ' . $page);
            }
            $file = __DIR__ . '/' . $page . '.php';
            if (!is_file($file)) {
                throw new \RuntimeException('页面不存在: ' . $page . '（front 目录可用: ' . implode('、', ut_front_pages()) . '）');
            }
            global $config;
            ut_sign_headers();
            $depth = ob_get_level();
            ob_start();
            try {
                require_once $file;
                $_ut_cls = \usualtool\Lib\Inc::GetClassName($file);
                if ($_ut_cls !== null) {
                    $_ut_ctrl = new $_ut_cls();
                    if (method_exists($_ut_ctrl, 'index') || method_exists($_ut_ctrl, '__call')) {
                        $_ut_ctrl->index();
                    }
                }
            } catch (\Throwable $e) {
                while (ob_get_level() > $depth) {
                    @ob_end_clean();
                }
                throw $e;
            }
            $out  = (string) ob_get_clean();
            $text = ut_to_utf8($out);
            $decoded = json_decode($text, true);
            if (is_array($decoded)) {
                foreach (['content', 'data', 'markdown', 'text', 'body'] as $key) {
                    if (isset($decoded[$key]) && is_string($decoded[$key])) {
                        return $decoded[$key];
                    }
                }
                $pretty = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                return $pretty === false ? $text : $pretty;
            }
            return $text;
        }
        // ---------- ut-video 视频生成（list_video_templates / create_video_job / get_video_job / list_video_jobs） ----------
        function ut_video_cfg(): array{
            $root = dirname(__DIR__, 4);
            return [
                // 引擎运行时目录（install-engine.php 装配目标：含 config.json 与 node_modules；vendor 内为包介质）
                'engine'     => $root . '/runtime/ut-video/engine',
                'jobs'       => $root . '/tmp/ut-video-jobs',
                'max_active' => 2,
            ];
        }
        function ut_video_find_node(): string{
            $isWin = DIRECTORY_SEPARATOR === '\\';
            $where = @shell_exec($isWin ? 'where node 2>NUL' : 'which node 2>/dev/null');
            if (is_string($where) && $where !== '') {
                $lines = array_filter(array_map('trim', explode("\n", str_replace("\r", '', $where))));
                foreach ($lines as $line) {
                    if ($line !== '' && ($isWin ? stripos($line, 'node.exe') !== false : strpos($line, '/node') !== false)) { return $line; }
                }
                foreach ($lines as $line) { if ($line !== '') { return $line; } }
            }
            return 'node';
        }
        function ut_video_state(array $st): string{
            $state = (string)($st['state'] ?? '');
            if (in_array($state, ['tts', 'generating', 'generated', 'rendering', 'encoding'], true)) { return 'running'; }
            return $state === '' ? 'queued' : $state;
        }
        function ut_video_read_status(string $dir): array{
            $raw = @file_get_contents($dir . '/status.json');
            $st = $raw === false ? [] : json_decode($raw, true);
            return is_array($st) ? $st : [];
        }
        function ut_video_log_tail(string $dir, int $tail = 40): string{
            $raw = @file_get_contents($dir . '/render.log');
            if ($raw === false) { return ''; }
            $rows = explode("\n", str_replace("\r", '', trim((string)$raw)));
            return implode("\n", array_slice($rows, -$tail));
        }
        function ut_video_active_count(array $cfg): int{
            $n = 0;
            foreach ((glob($cfg['jobs'] . '/*/status.json') ?: []) as $file) {
                $st = json_decode((string)@file_get_contents($file), true);
                if (is_array($st) && ut_video_state($st) === 'running') { $n++; }
            }
            foreach ((glob($cfg['jobs'] . '/*/job.json') ?: []) as $file) {
                if (!is_file(dirname($file) . '/status.json') && @filemtime($file) > time() - 600) { $n++; }
            }
            return $n;
        }
        function ut_video_public_url(string $id): string{
            global $config;
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
            $host = (string)($_SERVER['HTTP_HOST'] ?? '');
            $base = $host !== '' ? (($https ? 'https' : 'http') . '://' . $host) : '';
            if ($base === '') {
                $base = rtrim((string)($config['APPURL'] ?? ''), '/');
            }
            return $base === '' ? '' : $base . '/assets/upload/ai/' . rawurlencode($id) . '.mp4';
        }
        function ut_video_tool(array $CONFIG, string $name, array $args): array{
            $cfg = ut_video_cfg();
            if ($name === 'list_video_templates') {
                $out = [];
                foreach ((glob($cfg['engine'] . '/templates/*/template.cjs') ?: []) as $file) {
                    $dir = dirname($file);
                    $item = ['template' => basename($dir)];
                    $schema = @file_get_contents($dir . '/schema.json');
                    $item['schema'] = $schema !== false ? (json_decode($schema, true) ?: $schema) : null;
                    $example = @file_get_contents($dir . '/example.json');
                    $item['example'] = $example !== false ? (json_decode($example, true) ?: $example) : null;
                    $out[] = $item;
                }
                return ut_text_result(ut_json($out === [] ? ['error' => '未找到视频模板'] : $out));
            }
            if ($name === 'create_video_job') {
                $tpl = isset($args['template']) && is_string($args['template']) ? trim($args['template']) : '';
                $props = isset($args['props']) && is_array($args['props']) ? $args['props'] : null;
                if ($tpl === '' || preg_match('/^[A-Za-z0-9_-]+$/', $tpl) !== 1 || !is_dir($cfg['engine'] . '/templates/' . $tpl)) {
                    return ut_text_result('提交失败：template 无效，请先调用 list_video_templates 获取模板名');
                }
                if ($props === null) {
                    return ut_text_result('提交失败：缺少 props，请按模板 schema 构造（可参考 example）');
                }
                if (isset($props['narration']) && is_array($props['narration'])
                    && (!isset($props['narration']['items']) || !is_array($props['narration']['items']))) {
                    return ut_text_result('提交失败：props.narration.items 必须是 [{key,text}] 数组格式（对象格式会被跳过），或整个 narration 不传表示无配音');
                }
                $id = isset($args['id']) && is_string($args['id']) ? trim($args['id']) : '';
                if ($id === '') { $id = 'mcp-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 5); }
                if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) !== 1) {
                    return ut_text_result('提交失败：id 仅限字母数字-下划线，长度 1-64');
                }
                $dir = $cfg['jobs'] . '/' . $id;
                if (is_dir($dir)) {
                    $state = ut_video_state(ut_video_read_status($dir));
                    if ($state !== 'error' && $state !== 'done') {
                        return ut_text_result('提交失败：任务 ID ' . $id . ' 已存在且仍在 ' . $state . '，请换一个 id');
                    }
                } elseif (!@mkdir($dir, 0755, true)) {
                    return ut_text_result('提交失败：无法创建任务目录 ' . $dir);
                }
                $active = ut_video_active_count($cfg);
                if ($active >= (int)$cfg['max_active']) {
                    return ut_text_result('提交失败：当前已有 ' . $active . ' 个任务在运行/排队（上限 ' . $cfg['max_active'] . '），请稍后再试或先 get_video_job 查看进度');
                }
                @file_put_contents($dir . '/job.json', ut_json([
                    'id'       => $id,
                    'template' => $tpl,
                    'props'    => $props,
                ]));
                $log = $dir . '/render.log';
                @unlink($log);
                $cmdline = '"' . ut_video_find_node() . '" "' . $cfg['engine'] . '/render-job.cjs" "' . $dir . '" >> "' . $log . '" 2>&1';
                if (DIRECTORY_SEPARATOR === '\\') {
                    try {
                        $sh = new \COM('WScript.Shell');
                        $sh->Run($cmdline, 0, false);
                    } catch (\Throwable $e) {
                        @pclose(@popen('start /B "" ' . $cmdline, 'r'));
                    }
                } else {
                    @pclose(@popen('nohup ' . $cmdline . ' &', 'r'));
                }
                $queued = $active > 0 ? '（当前有 ' . $active . ' 个任务在跑，本任务将在引擎锁释放后开始）' : '';
                return ut_text_result(ut_json([
                    'ok'     => true,
                    'job_id' => $id,
                    'state'  => 'queued',
                    'hint'   => '渲染约需 2-6 分钟，请每 20-30 秒调用 get_video_job 轮询' . $queued,
                ]));
            }
            if ($name === 'get_video_job') {
                $id = isset($args['id']) && is_string($args['id']) ? trim($args['id']) : '';
                if ($id === '' || preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) !== 1 || !is_dir($cfg['jobs'] . '/' . $id)) {
                    return ut_text_result('查询失败：任务不存在（id=' . $id . '）');
                }
                $dir = $cfg['jobs'] . '/' . $id;
                $st = ut_video_read_status($dir);
                $state = ut_video_state($st);
                $out = ['job_id' => $id, 'state' => $state, 'message' => (string)($st['message'] ?? '')];
                if ($state === 'running') { $out['log_tail'] = ut_video_log_tail($dir); }
                if ($state === 'done') {
                    $out['duration'] = (string)($st['duration'] ?? '');
                    $out['public_file'] = (string)($st['publicFile'] ?? '');
                    $out['url'] = ut_video_public_url($id);
                    $out['output_file'] = $dir . '/output.mp4';
                }
                if ($state === 'error') { $out['log_tail'] = ut_video_log_tail($dir, 20); }
                return ut_text_result(ut_json($out));
            }
            if ($name === 'list_video_jobs') {
                $rows = [];
                $files = glob($cfg['jobs'] . '/*/job.json') ?: [];
                usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
                foreach (array_slice($files, 0, 20) as $file) {
                    $st = ut_video_read_status(dirname($file));
                    $rows[] = [
                        'job_id'  => basename(dirname($file)),
                        'state'   => ut_video_state($st),
                        'message' => (string)($st['message'] ?? ''),
                        'duration'=> (string)($st['duration'] ?? ''),
                    ];
                }
                return ut_text_result(ut_json($rows));
            }
            throw new \RuntimeException('未知工具: ' . $name);
        }
        function ut_tool_definitions(array $CONFIG): array{
            $defs = [];
            foreach ($CONFIG['pages'] as $page => $meta) {
                $defs[] = [
                    'name'        => 'get_' . str_replace('-', '_', (string) $page),
                    'description' => (string) $meta['desc'] . '（返回 Markdown/JSON 格式内容）',
                    'inputSchema' => [
                        'type'                 => 'object',
                        'properties'           => new \stdClass(),
                        'additionalProperties' => false,
                    ],
                ];
            }
            $defs[] = [
                'name'        => 'get_page',
                'description' => '按页面名获取框架数据（须为 ut-api模块下的页面，查询数据请用 data-query 页面）。',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'page' => ['type' => 'string', 'description' => '页面名，例如 data-work'],
                    ],
                    'required'   => ['page'],
                ],
            ];
            $defs[] = [
                'name'        => 'get_data_query',
                'description' => '只读查询白名单表。where 用 ? 占位，param 按顺序传值（数量必须相等）；不传 field 返回全部非保护字段。',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'table' => ['type'=>'string','description'=>'表名，须在 cms_api.opentable 白名单内'],
                        'field' => ['type'=>'string','description'=>'返回字段，逗号分隔，例如 id,title'],
                        'where' => ['type'=>'string','description'=>'条件，占位符用 ?，例如 id=?'],
                        'param' => ['type'=>'array','items'=>['type'=>'string'],'description'=>'与 where 中 ? 顺序对应的值；where 无 ? 时不要传'],
                        'order' => ['type'=>'string','description'=>'排序，例如 id desc'],
                        'limit' => ['type'=>'string','description'=>'条数，写 20 或 0,20，上限 100，默认 0,20'],
                    ],
                    'required'             => ['table'],
                    'additionalProperties' => false,
                ],
            ];
            $defs[] = [
                'name'        => 'get_ticket',
                'description' => '领取一次性写入票据（write_data 的 ticket 参数），5 分钟内有效，绑定当前 IP 与 appid，每分钟限领 5 次',
                'inputSchema' => [
                    'type'                 => 'object',
                    'properties'           => new \stdClass(),
                    'additionalProperties' => false,
                ],
            ];
            $defs[] = [
                'name'        => 'write_data',
                'description' => '写入一条数据到白名单表：必须先调用 get_ticket 领取一次性票据并作为 ticket 传入；自动剔除保护字段、校验必填字段与字段类型，时间字段由服务端按入库时间填充，图片字段留空，返回新记录 ID，写入会在 cms_api_log 留痕。表须在 cms_api.opentable 内。',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'table'  => ['type' => 'string', 'description' => '目标表名，须在 cms_api.opentable 白名单内'],
                        'data'   => [
                            'type'                 => 'object',
                            'description'          => '要写入的字段键值对，字段名须与表结构一致，未知字段会被忽略',
                            'additionalProperties' => true,
                        ],
                        'ticket' => ['type' => 'string', 'description' => '一次性写入票据，先调用 get_ticket 领取，5 分钟内有效'],
                    ],
                    'required'   => ['table', 'data', 'ticket'],
                ],
            ];
            $defs[] = [
                'name'        => 'list_pages',
                'description' => '列出当前 MCP 服务已支持的框架数据页面',
                'inputSchema' => [
                    'type'                 => 'object',
                    'properties'           => new \stdClass(),
                    'additionalProperties' => false,
                ],
            ];
            $defs[] = [
                'name'        => 'list_video_templates',
                'description' => '列出 UT框架 ut-video 可用的视频模板，返回每个模板的名称、字段 schema（JSON）与示例文案，用于构造 create_video_job 的 props。注意：模板不强制 narration 字段，但成片默认需要配音——构造 props 时必须带上 narration.items=[{key,text}] 并覆盖全部场景（key 规则参考 example.json），用户未提供旁白时须自行拟写',
                'inputSchema' => [
                    'type'                 => 'object',
                    'properties'           => new \stdClass(),
                    'additionalProperties' => false,
                ],
            ];
            $defs[] = [
                'name'        => 'create_video_job',
                'description' => '提交一个 AI 视频渲染任务（异步）。根据 list_video_templates 返回的 schema 构造 props。硬性要求：props.narration.items 必须为 [{key,text}] 数组，且 key 须覆盖全部场景（cover、每个 section、outro 各至少一条文案）；用户未提供旁白时你必须根据标题/要点自行拟写后再提交，不允许提交无配音任务（缺失将导致成片静音且不报错）。key 取值规则参考模板 example.json。返回 job_id，渲染约需 2-6 分钟，期间用 get_video_job 轮询；引擎内置锁，多任务自动排队。',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'template' => ['type' => 'string', 'description' => '模板名，来自 list_video_templates'],
                        'props'    => ['type' => 'object', 'description' => '模板入参，结构与模板 schema.json 一致；narration={voice,rate,items:[{key,text}]} 必须携带且覆盖全部场景（无声任务不可提交）'],
                        'id'       => ['type' => 'string', 'description' => '任务 ID（可选，默认 mcp-日期-随机），仅限字母数字-下划线，将作为成片文件名'],
                    ],
                    'required'   => ['template', 'props'],
                    'additionalProperties' => false,
                ],
            ];
            $defs[] = [
                'name'        => 'get_video_job',
                'description' => '查询视频渲染任务状态。state=running 时返回进度日志尾；done 时返回成片时长、文件路径与公开访问 URL；error 时返回失败原因。建议每 20-30 秒轮询一次。',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'id' => ['type' => 'string', 'description' => 'create_video_job 返回的任务 ID'],
                    ],
                    'required'   => ['id'],
                    'additionalProperties' => false,
                ],
            ];
            $defs[] = [
                'name'        => 'list_video_jobs',
                'description' => '列出最近的视频渲染任务及状态（最多 20 条）',
                'inputSchema' => [
                    'type'                 => 'object',
                    'properties'           => new \stdClass(),
                    'additionalProperties' => false,
                ],
            ];
            return $defs;
        }
        function ut_verify_ticket(string $ticket): string{
            if (!class_exists('usualtool\\Lib\\Data') || !class_exists('usualtool\\Lib\\Inc')) {
                return '服务依赖不可用';
            }
            $appid = trim((string) ($_SERVER['HTTP_APPID'] ?? ''));
            $ip = (string) \usualtool\Lib\Inc::GetIp();
            $res = \usualtool\Lib\Data::QueryData('cms_api_secret', 'id,addtime,usetime,ip,appid', 'secret=?', '', '1', array($ticket));
            if (!isset($res['querynum']) || (int) $res['querynum'] <= 0) {
                return '票据不存在';
            }
            $row = $res['querydata'][0];
            if (!empty($row['usetime'])) {
                return '票据已被使用';
            }
            if (strtotime((string) $row['addtime']) < time() - 300) {
                return '票据已过期（5 分钟内有效）';
            }
            if (trim((string) $row['ip']) !== $ip) {
                return '票据 IP 不匹配';
            }
            if ($appid === '' || trim((string) $row['appid']) !== $appid) {
                return '票据 appid 不匹配';
            }
            return '';
        }
        function ut_consume_ticket(string $ticket): bool{
            \usualtool\Lib\Data::RunYu(
                'update `cms_api_secret` set usetime=? where secret=? and usetime is null and addtime>=?',
                array(date('Y-m-d H:i:s'), $ticket, date('Y-m-d H:i:s', time() - 300))
            );
            $rc = \usualtool\Lib\Data::RunYu('select row_count() as n', array());
            return (int) ($rc['querydata'][0]['n'] ?? 0) === 1;
        }
        function ut_log_write(string $ticket, string $table, array $data): void{
            $detail = json_encode(array('data' => $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (strlen((string) $detail) > 2000) {
                $detail = function_exists('mb_substr')
                    ? mb_substr((string) $detail, 0, 600)
                    : substr((string) $detail, 0, 2000);
            }
            \usualtool\Lib\Data::InsertData('cms_api_log', array(
                'act'     => 'add',
                'utable'  => $table,
                'uwhere'  => '',
                'udata'   => (string) $detail,
                'usecret' => $ticket,
                'ip'      => (string) \usualtool\Lib\Inc::GetIp(),
                'addtime' => date('Y-m-d H:i:s'),
            ));
        }
        function ut_text_result(string $text): array{
            return ['content' => [['type' => 'text', 'text' => $text]]];
        }
        function ut_call_tool(array $CONFIG, string $name, array $args): array{
            if ($name === 'list_pages') {
                $lines = [];
                foreach ($CONFIG['pages'] as $page => $meta) {
                    $lines[] = '- ' . $page . '：' . $meta['title'] . ' —— ' . $meta['desc'];
                }
                return ut_text_result("已支持的数据页面：\n" . implode("\n", $lines));
            }
            if ($name === 'get_ticket') {
                return ut_text_result(ut_fetch($CONFIG, 'data-secret'));
            }
            if ($name === 'write_data') {
                $table  = isset($args['table']) && is_string($args['table']) ? trim($args['table']) : '';
                $data   = isset($args['data']) && is_array($args['data']) ? $args['data'] : [];
                $ticket = isset($args['ticket']) && is_string($args['ticket']) ? trim($args['ticket']) : '';
                if ($ticket === '') {
                    return [
                        'content' => [['type' => 'text', 'text' => '写入失败：缺少 ticket 参数，请先调用 get_ticket 领取一次性票据（5 分钟内有效）']],
                        'isError' => true,
                    ];
                }
                if (!preg_match('/^[a-f0-9]{48}$/', $ticket)) {
                    return [
                        'content' => [['type' => 'text', 'text' => '写入失败：票据格式错误（应为 48 位十六进制字符串）']],
                        'isError' => true,
                    ];
                }
                $terr = ut_verify_ticket($ticket);
                if ($terr !== '') {
                    return [
                        'content' => [['type' => 'text', 'text' => '写入失败：' . $terr]],
                        'isError' => true,
                    ];
                }
                if (!ut_consume_ticket($ticket)) {
                    return [
                        'content' => [['type' => 'text', 'text' => '写入失败：票据已被使用，请重新领取']],
                        'isError' => true,
                    ];
                }
                if (!class_exists('Model\\Ut_api\\Writer')) {
                    throw new \RuntimeException('写入服务未安装：app/modules/ut-api/model/Writer.php');
                }
                $writer = new \Model\Ut_api\Writer();
                $saved  = $writer->Insert($table, $data);
                if (empty($saved['ok'])) {
                    return [
                        'content' => [['type' => 'text', 'text' => '写入失败：' . (string) $saved['error']]],
                        'isError' => true,
                    ];
                }
                ut_log_write($ticket, $table, $data);
                return ut_text_result(
                    '已写入 ' . $table . '，ID=' . $saved['id'] . "\n"
                    . json_encode($saved['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                );
            }
            if ($name === 'get_data_query') {
                foreach ($args as $key => $value) {
                    if (!is_string($key) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
                        continue;
                    }
                    if (is_array($value)) {
                        $val = json_encode($value, JSON_UNESCAPED_UNICODE);
                    } elseif (is_scalar($value)) {
                        $val = (string) $value;
                    } else {
                        continue;
                    }
                    $_GET[$key]   = $val;
                    $_POST[$key]  = $val;
                    $_REQUEST[$key] = $val;
                }
                return ut_text_result(ut_fetch($CONFIG, 'data-query'));
            }
            if (in_array($name, ['list_video_templates', 'create_video_job', 'get_video_job', 'list_video_jobs'], true)) {
                return ut_video_tool($CONFIG, $name, $args);
            }
            if ($name === 'get_page') {
                $page = isset($args['page']) && is_string($args['page']) ? trim($args['page']) : '';
            } elseif (strncmp($name, 'get_', 4) === 0) {
                $slug = substr($name, 4);
                $page = null;
                foreach ($CONFIG['pages'] as $candidate => $meta) {
                    if (str_replace('-', '_', (string) $candidate) === $slug) {
                        $page = (string) $candidate;
                        break;
                    }
                }
                if ($page === null) {
                    $page = str_replace('_', '-', $slug);
                }
            } else {
                throw new \RuntimeException('未知工具: ' . $name);
            }
            return ut_text_result(ut_fetch($CONFIG, (string) $page));
        }
        function ut_rpc_result($id, $result): array{
            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
        }
        function ut_rpc_error($id, int $code, string $message): array{
            return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
        }
        function ut_handle_message(array $msg, array $CONFIG){
            $method = isset($msg['method']) && is_string($msg['method']) ? $msg['method'] : '';
            $id     = array_key_exists('id', $msg) ? $msg['id'] : null;
            $params = isset($msg['params']) && is_array($msg['params']) ? $msg['params'] : [];
            $isRequest = ($id !== null);
            if ($isRequest) {
                $GLOBALS['__ut_req_id'] = $id;
            }
            if ($method === '') {
                return $isRequest ? ut_rpc_error($id, -32600, 'Invalid Request: missing method') : null;
            }
            if ($method === 'initialize') {
                $supported  = ['2024-11-05', '2025-03-26', '2025-06-18'];
                $clientVer  = isset($params['protocolVersion']) ? (string) $params['protocolVersion'] : '';
                $negotiated = in_array($clientVer, $supported, true) ? $clientVer : '2024-11-05';
                $utInit = [
                    'protocolVersion' => $negotiated,
                    'capabilities'    => ['tools' => ['listChanged' => false]],
                    'serverInfo'      => [
                        'name'    => (string) $CONFIG['server_name'],
                        'version' => (string) $CONFIG['server_version'],
                    ],
                    'instructions'    => '本服务提供框架数据查询写入与 AI 视频生成。数据：get_data_work 看概况；get_data_query 查白名单表（table/where）；write_data 写入，必须先 get_ticket 领一次性票据；其他页面用 get_page。视频：list_video_templates 拿模板 schema 与示例 → create_video_job 提交（narration.items 必须为 [{key,text}] 数组）→ 每 20-30 秒 get_video_job 轮询 → done 后取 url/public_file 交付；list_video_jobs 看历史任务。',
                ];
                if ((string) $CONFIG['utcode'] === '0') {
                    $utInit['utcode_warning'] = 'UTCODE 为默认值 0，存在安全风险，请在 .ut.config 中设置 UTCODE 后重新生效（token 将随之变化）';
                }
                return ut_rpc_result($id, $utInit);
            }
            if ($method === 'tools/list') {
                return ut_rpc_result($id, ['tools' => ut_tool_definitions($CONFIG)]);
            }
            if ($method === 'tools/call') {
                $name = isset($params['name']) && is_string($params['name']) ? $params['name'] : '';
                $args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : [];
                try {
                    return ut_rpc_result($id, ut_call_tool($CONFIG, $name, $args));
                } catch (\Throwable $e) {
                    error_log('[UT-MCP] tool ' . $name . ' failed: ' . $e->getMessage());
                    return ut_rpc_result($id, [
                        'content' => [['type' => 'text', 'text' => '工具执行出错: ' . $e->getMessage()]],
                        'isError' => true,
                    ]);
                }
            }
            if ($method === 'ping') {
                return ut_rpc_result($id, new \stdClass());
            }
            if ($method === 'resources/list' || $method === 'resources/templates/list') {
                return ut_rpc_result($id, ['resources' => []]);
            }
            if ($method === 'prompts/list') {
                return ut_rpc_result($id, ['prompts' => []]);
            }
            if (in_array($method, [
                'notifications/initialized',
                'initialized',
                'notifications/cancelled',
                'notifications/progress',
                'notifications/roots/list_changed',
                'logging/setLevel',
            ], true)) {
                return null;
            }
            return $isRequest ? ut_rpc_error($id, -32601, 'Method not found: ' . $method) : null;
        }
        function ut_route(array $CONFIG, $msgs): void{
            $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            if ($method === 'GET') {
                if (isset($_GET['tools'])) {
                    ut_respond_json(200, ['tools' => ut_tool_definitions($CONFIG)]);
                    return;
                }
                if (isset($_GET['dump'])) {
                    $page = is_string($_GET['dump']) ? trim($_GET['dump']) : '';
                    if ($page === '') {
                        $page = (string) key($CONFIG['pages']);
                    }
                    ut_respond_text(200, ut_fetch($CONFIG, $page));
                    return;
                }
                if (isset($_GET['selftest'])) {
                    global $config, $_modpath_, $_form_;
                    $via = 'none';
                    ut_request_token($via);
                    $report = [
                        'php' => [
                            'version'      => PHP_VERSION,
                            'sapi'         => PHP_SAPI,
                            'timezone_ini' => (string) ini_get('date.timezone'),
                            'display_err'  => (string) ini_get('display_errors'),
                            'ob_level'     => ob_get_level(),
                        ],
                        'framework' => [
                            'utcode_set' => !empty($config['UTCODE']),
                            'appurl'     => (string) ($config['APPURL'] ?? ''),
                            'module'     => (string) ($_modpath_ ?? ''),
                            'form'       => (string) ($_form_ ?? ''),
                            'front_pages'=> ut_front_pages(),
                        ],
                        'config' => [
                            'token_required' => (string) $CONFIG['token'] !== '',
                            'auth_via'       => $via,
                            'pages'          => array_keys($CONFIG['pages']),
                            'server'         => (string) $CONFIG['server_name'] . ' v' . (string) $CONFIG['server_version'],
                        ],
                        'api' => [],
                    ];
                    $page    = (string) key($CONFIG['pages']);
                    $started = microtime(true);
                    try {
                        $content = ut_fetch($CONFIG, $page);
                        $report['api'] = [
                            'page'       => $page,
                            'ok'         => true,
                            'bytes'      => strlen($content),
                            'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
                            'preview'    => substr($content, 0, 300),
                        ];
                    } catch (\Throwable $e) {
                        $report['api'] = ['page' => $page, 'ok' => false, 'error' => $e->getMessage()];
                    }
                    ut_respond_json(200, $report);
                    return;
                }
                header('Allow: POST, GET, OPTIONS');
                ut_respond_json(405, [
                    'error' => 'Method Not Allowed',
                    'hint'  => 'MCP 端点请使用 POST 发送 JSON-RPC；浏览器自检请访问 health=1 / selftest=1 / tools=1 / dump=data-work',
                ]);
                return;
            }
            if ($method !== 'POST') {
                header('Allow: POST, GET, OPTIONS');
                ut_respond_json(405, ['error' => 'Method Not Allowed', 'hint' => 'Use POST for JSON-RPC']);
                return;
            }
            $responses = [];
            foreach ((array) $msgs as $item) {
                if (is_array($item)) {
                    $response = ut_handle_message($item, $CONFIG);
                    if ($response !== null) {
                        $responses[] = $response;
                    }
                }
            }
            if ($responses === []) {
                ut_respond_empty(202);
                return;
            }
            $payload = count($responses) === 1 ? $responses[0] : $responses;
            $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string) $_SERVER['HTTP_ACCEPT'] : '';
            if (strpos($accept, 'text/event-stream') !== false && strpos($accept, 'application/json') === false) {
                ut_discard_buffer();
                if (!headers_sent()) {
                    http_response_code(200);
                    header('Content-Type: text/event-stream; charset=utf-8');
                    header('Cache-Control: no-cache, no-transform');
                    header('X-Accel-Buffering: no');
                }
                echo 'event: message' . "\n" . 'data: ' . ut_json($payload) . "\n\n";
                $GLOBALS['__ut_responded'] = true;
                return;
            }
            ut_respond_json(200, $payload);
        }
        try {
            $GLOBALS['__ut_cfg_src'] = 'native($config)';
            $GLOBALS['config'] = (isset($config) && is_array($config) && !empty($config))
                ? $config
                : (class_exists('usualtool\\Lib\\Inc') ? \usualtool\Lib\Inc::GetConfig() : null);
            $ut_msgs = null;
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
                $ut_msgs = ut_parse_body($CONFIG);
                if ($ut_msgs === false) {
                    return;
                }
            }
            if (!ut_ip_whitelist()) {
                return;
            }
            ut_bridge_headers();
            if (!ut_gate($CONFIG)) {
                return;
            }
            ut_route($CONFIG, $ut_msgs);
        } catch (\Throwable $e) {
            error_log('[UT-MCP] unhandled: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            if (!$GLOBALS['__ut_responded']) {
                ut_respond_json(500, ['jsonrpc' => '2.0', 'id' => ($GLOBALS['__ut_req_id'] ?? null), 'error' => ['code' => -32603, 'message' => 'Internal error: ' . $e->getMessage()]]);
            }
        }
    }
}