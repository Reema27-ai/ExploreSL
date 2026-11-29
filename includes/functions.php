<?php
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function is_logged_in(){return !empty($_SESSION['user_id']);}
function require_login(){if(!is_logged_in()){header('Location: ../auth/login.php');exit;}}
function require_admin(){require_login();if(($_SESSION['role']??'')!=='admin'){http_response_code(403);exit('Administrator access required.');}}
function redirect($url){header('Location: '.$url);exit;}

function youtube_embed($url) {
    $url = trim((string)$url);

    if (empty($url)) {
        return '';
    }

    $id = '';

    $parts = parse_url($url);

    if (!$parts) {
        return '';
    }

    $host = strtolower($parts['host'] ?? '');
    $path = trim($parts['path'] ?? '', '/');

    // Short YouTube links
    if ($host === 'youtu.be' || $host === 'www.youtu.be') {
        $id = explode('/', $path)[0] ?? '';
    }

    // Standard YouTube links
    elseif (
        in_array($host, [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com'
        ], true)
    ) {
        if (preg_match('/(?:^|&)v=([^&]+)/', $parts['query'] ?? '', $matches)) {
            $id = $matches[1];
        } elseif (preg_match('~^(?:embed|shorts|live)/([^/]+)~', $path, $matches)) {
            $id = $matches[1];
        }
    }

    // Validate YouTube video ID
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
        return '';
    }

    return 'https://www.youtube-nocookie.com/embed/' . $id;
}

