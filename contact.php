<?php
/**
 * Contact form endpoint. The form itself lives in the #contact section of index.php;
 * it posts here (AJAX returns JSON, a regular POST redirects back to #contact).
 */
require __DIR__ . '/includes/bootstrap.php';

$company = config('company');
$services = get_active_services();

/* ---------- Handle enquiry submission (AJAX or regular POST) ---------- */
if (is_post()) {
    $data = [
        'name'    => trim((string) ($_POST['name'] ?? '')),
        'email'   => trim((string) ($_POST['email'] ?? '')),
        'phone'   => trim((string) ($_POST['phone'] ?? '')),
        'service' => trim((string) ($_POST['service'] ?? '')),
        'message' => trim((string) ($_POST['message'] ?? '')),
    ];
    $errors = [];
    $message = '';

    if (!csrf_verify()) {
        $message = 'Your session has expired. Please refresh the page and try again.';
    } elseif (!empty($_POST['website'])) {
        // Honeypot filled in: pretend success to bots.
        $message = 'ok';
    } else {
        $digits = preg_replace('/\D/', '', $data['phone']);
        if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 120) $errors['name'] = 'Please enter your full name.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 190) $errors['email'] = 'Please enter a valid e-mail address.';
        if (!preg_match('/^[+()\d\s.-]+$/', $data['phone']) || strlen($digits) < 7 || strlen($digits) > 15) $errors['phone'] = 'Please enter a valid phone number.';
        if (mb_strlen($data['message']) < 10) $errors['message'] = 'Please tell us a little more (at least 10 characters).';
        if (mb_strlen($data['message']) > 3000) $errors['message'] = 'Message is too long (max 3000 characters).';
        $validServices = array_column($services, 'title');
        if ($data['service'] !== '' && !in_array($data['service'], $validServices, true) && $data['service'] !== 'Other') {
            $data['service'] = '';
        }

        $recent = (int) db_value('SELECT COUNT(*) FROM enquiries WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [client_ip()]);
        if ($recent >= 5) {
            $message = 'You have sent several messages recently. Please call us or try again later.';
        } elseif ($errors) {
            $message = 'Please correct the highlighted fields.';
        } else {
            db_exec(
                'INSERT INTO enquiries (name, email, phone, service, message, ip, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$data['name'], $data['email'], $data['phone'], $data['service'] ?: null, $data['message'], client_ip(), substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]
            );
            if (config('mail.notify')) {
                $body = "New enquiry from the website\n\nName: {$data['name']}\nE-mail: {$data['email']}\nPhone: {$data['phone']}\nService: {$data['service']}\n\n{$data['message']}\n";
                $headers = 'From: ' . config('mail.from') . "\r\nReply-To: " . str_replace(["\r", "\n"], '', $data['email']);
                @mail(config('mail.to'), 'New website enquiry from ' . str_replace(["\r", "\n"], '', $data['name']), $body, $headers);
            }
            $message = 'ok';
        }
    }

    $ok = $message === 'ok';
    $successText = 'Thank you! Your message has been received. Our team will contact you within one business day.';
    if (is_ajax()) {
        json_response(['ok' => $ok, 'message' => $ok ? $successText : $message, 'errors' => $errors], $ok ? 200 : 422);
    }
    if ($ok) {
        clear_old();
        flash('success', $successText);
    } else {
        set_old($data + ['_errors' => $errors]);
        flash('error', $message);
    }
    redirect('#contact');
}

// Visiting contact.php directly: go to the Contact section of the single page (keeping ?service=).
$service = trim((string) ($_GET['service'] ?? ''));
header('Location: ' . url($service !== '' ? '?service=' . rawurlencode($service) : '') . '#contact', true, 301);
exit;
