<?php
declare(strict_types=1);

function handle_contact_request(): never
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST, OPTIONS');
        respond(['ok' => false, 'error' => 'Only POST is supported.'], 405);
    }

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && !contact_origin_is_allowed($origin)) {
        respond(['ok' => false, 'error' => 'Origin not allowed.'], 403);
    }

    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        // Quietly accept the honeypot submission without sending mail.
        respond(['ok' => true, 'message' => 'Message received.']);
    }

    $name = contact_post_value('name');
    $email = contact_post_value('email');
    $phone = contact_post_value('phone');
    $message = trim(contact_post_value('message'));

    $name = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $name));
    $phone = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $phone));
    $message = str_replace("\0", '', $message);

    if ($name === '' || strlen($name) > 160) {
        respond(['ok' => false, 'error' => 'Enter a valid name.'], 422);
    }
    if ($email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        respond(['ok' => false, 'error' => 'Enter a valid email address.'], 422);
    }
    if (strlen($phone) > 40) {
        respond(['ok' => false, 'error' => 'Phone number is too long.'], 422);
    }
    if ($message === '' || strlen($message) > 20000) {
        respond(['ok' => false, 'error' => 'Message is too long.'], 422);
    }

    $attachment = contact_read_attachment();
    if (!contact_rate_limit_allows()) {
        respond(['ok' => false, 'error' => 'Too many messages. Try again later.'], 429);
    }

    global $contactTo, $contactFrom;
    $defaultAddress = 'vdsecretaria@virgendolorosatarapoto.edu.pe';
    $to = getenv('CONTACT_TO') ?: ($contactTo ?? $defaultAddress);
    $from = getenv('CONTACT_FROM') ?: ($contactFrom ?? $defaultAddress);

    if (!is_string($to) || filter_var($to, FILTER_VALIDATE_EMAIL) === false ||
        !is_string($from) || filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
        error_log('Contact form email configuration is invalid.');
        respond(['ok' => false, 'error' => 'Email service is not configured.'], 503);
    }
    if (!function_exists('mail')) {
        error_log('Contact form unavailable: PHP mail() is disabled.');
        respond(['ok' => false, 'error' => 'Email service is unavailable.'], 503);
    }

    $text = implode("\r\n", [
        'Nuevo mensaje del sitio web de Virgen Dolorosa',
        '',
        'Nombre: ' . $name,
        'Correo: ' . $email,
        'Telefono: ' . ($phone !== '' ? $phone : 'No indicado'),
        '',
        'Mensaje:',
        $message,
    ]);

    $boundary = '=_VD_' . bin2hex(random_bytes(18));
    $body = '--' . $boundary . "\r\n" .
        "Content-Type: text/plain; charset=UTF-8\r\n" .
        "Content-Transfer-Encoding: 8bit\r\n\r\n" . $text . "\r\n";

    if ($attachment !== null) {
        $body .= '--' . $boundary . "\r\n" .
            'Content-Type: ' . $attachment['mime'] . '; name="' . $attachment['name'] . "\"\r\n" .
            "Content-Transfer-Encoding: base64\r\n" .
            'Content-Disposition: attachment; filename="' . $attachment['name'] . "\"\r\n\r\n" .
            chunk_split(base64_encode($attachment['contents']), 76, "\r\n") . "\r\n";
    }
    $body .= '--' . $boundary . "--\r\n";

    $headers = [
        'From: I.E. Virgen Dolorosa <' . $from . '>',
        'Reply-To: ' . $email,
        'MIME-Version: 1.0',
        'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
        'X-Mailer: PHP/' . PHP_VERSION,
    ];
    $subject = '=?UTF-8?B?' . base64_encode('Nuevo mensaje desde el formulario web') . '?=';

    try {
        $sent = mail($to, $subject, $body, implode("\r\n", $headers), '-f' . $from);
    } catch (Throwable $error) {
        error_log('Contact form mail() threw an exception.');
        $sent = false;
    }

    if (!$sent) {
        error_log('Contact form mail() did not accept the message.');
        respond(['ok' => false, 'error' => 'Message could not be sent.'], 502);
    }

    respond(['ok' => true, 'message' => 'Message accepted for delivery.']);
}

function contact_post_value(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function contact_origin_is_allowed(string $origin): bool
{
    $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
    $requestHost = strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
    $isLocal = in_array($originHost, ['localhost', '127.0.0.1', '::1'], true);
    $normalize = static fn (string $host): string => preg_replace('/^www\./', '', $host) ?? $host;

    return $isLocal || ($originHost !== '' && $requestHost !== '' && $normalize($originHost) === $normalize($requestHost));
}

function contact_read_attachment(): ?array
{
    $file = $_FILES['attachment'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        !isset($file['tmp_name'], $file['name'], $file['size']) ||
        !is_uploaded_file((string) $file['tmp_name'])) {
        respond(['ok' => false, 'error' => 'The attachment could not be uploaded.'], 400);
    }

    $maxBytes = 5 * 1024 * 1024;
    if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxBytes) {
        respond(['ok' => false, 'error' => 'The attachment must be 5 MB or smaller.'], 413);
    }

    $originalName = basename((string) $file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    ];
    if (!isset($allowed[$extension]) || !class_exists('finfo')) {
        respond(['ok' => false, 'error' => 'This attachment type is not supported.'], 415);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    if (!is_string($mime) || !in_array($mime, $allowed[$extension], true)) {
        respond(['ok' => false, 'error' => 'This attachment type is not supported.'], 415);
    }

    $contents = file_get_contents((string) $file['tmp_name']);
    if (!is_string($contents)) {
        respond(['ok' => false, 'error' => 'The attachment could not be read.'], 400);
    }

    $safeName = preg_replace('/[^A-Za-z0-9._ -]/', '_', $originalName) ?: 'attachment.' . $extension;
    return ['name' => $safeName, 'mime' => $mime, 'contents' => $contents];
}

function contact_rate_limit_allows(): bool
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR .
        'vd-contact-' . hash('sha256', $ip) . '.json';
    $handle = @fopen($path, 'c+');
    if ($handle === false) {
        error_log('Contact form rate limit storage is unavailable.');
        return true;
    }

    flock($handle, LOCK_EX);
    $raw = stream_get_contents($handle);
    $timestamps = json_decode(is_string($raw) ? $raw : '', true);
    $now = time();
    $timestamps = is_array($timestamps) ? array_values(array_filter($timestamps, static fn ($time): bool => is_int($time) && $time > $now - 3600)) : [];
    if (count($timestamps) >= 5) {
        flock($handle, LOCK_UN);
        fclose($handle);
        return false;
    }

    $timestamps[] = $now;
    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, json_encode($timestamps));
    fflush($handle);
    @chmod($path, 0600);
    flock($handle, LOCK_UN);
    fclose($handle);
    return true;
}