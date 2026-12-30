<?php
declare(strict_types=1);

final class AdminController
{
    public static function loginForm(): void
    {
        if (Auth::check()) redirect('/admin');
        echo View::render('admin/login.php', ['pageTitle' => 'Admin Login', '_layout' => '']);
    }

    public static function login(): void
    {
        Csrf::requireValid();
        $ip = client_ip();
        if (!rate_limit('login:' . $ip, 10, 900)) {
            flash('error', 'Too many login attempts. Please try again in 15 minutes.');
            redirect('/admin/login');
        }
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        if (!Auth::attempt($email, $password)) {
            flash('error', 'Invalid email or password.');
            redirect('/admin/login');
        }
        audit('login', 'user', Auth::id());
        $to = $_SESSION['intended'] ?? '/admin';
        unset($_SESSION['intended']);
        redirect($to);
    }

    public static function logout(): void
    {
        Csrf::requireValid();
        audit('logout', 'user', Auth::id());
        Auth::logout();
        redirect('/admin/login');
    }

    public static function dashboard(): void
    {
        Auth::requireLogin();
        $pdo = Database::pdo();
        $today = gmdate('Y-m-d');
        $stats = [
            'new_today' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE date(created_at)=date('now')")->fetchColumn(),
            'uncontacted' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status IN ('New','Attempted Contact')")->fetchColumn(),
            'high_priority' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE priority='high' AND status NOT IN ('Booked','Lost')")->fetchColumn(),
            'overdue' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE next_followup_at IS NOT NULL AND datetime(next_followup_at) < datetime('now') AND status NOT IN ('Booked','Lost')")->fetchColumn(),
            'total_7d' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE created_at >= datetime('now','-7 days')")->fetchColumn(),
            'booked_7d' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status='Booked' AND updated_at >= datetime('now','-7 days')")->fetchColumn(),
            'total_30d' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE created_at >= datetime('now','-30 days')")->fetchColumn(),
            'booked_30d' => (int)$pdo->query("SELECT COUNT(*) FROM leads WHERE status='Booked' AND updated_at >= datetime('now','-30 days')")->fetchColumn(),
            'upcoming' => (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status IN ('Pending','Confirmed') AND (preferred_date > date('now','localtime') OR (preferred_date = date('now','localtime') AND preferred_time >= time('now','localtime')))")->fetchColumn(),
        ];
        $recent = $pdo->query("SELECT l.*, t.title AS treatment_title FROM leads l LEFT JOIN treatments t ON t.slug = l.treatment_slug ORDER BY l.created_at DESC LIMIT 8")->fetchAll();
        $overdueList = $pdo->query("SELECT l.*, t.title AS treatment_title FROM leads l LEFT JOIN treatments t ON t.slug = l.treatment_slug WHERE l.next_followup_at IS NOT NULL AND datetime(l.next_followup_at) < datetime('now') AND l.status NOT IN ('Booked','Lost') ORDER BY l.next_followup_at ASC LIMIT 6")->fetchAll();
        echo View::render('admin/dashboard.php', compact('stats', 'recent', 'overdueList') + ['pageTitle' => 'Dashboard']);
    }

    public static function leads(): void
    {
        Auth::requireLogin();
        [$where, $params] = self::leadFilters();
        $sql = "SELECT l.*, t.title AS treatment_title, u.name AS assignee_name
                FROM leads l
                LEFT JOIN treatments t ON t.slug = l.treatment_slug
                LEFT JOIN users u ON u.id = l.assigned_to
                $where ORDER BY 
                  CASE WHEN l.priority='high' AND l.status NOT IN ('Booked','Lost') THEN 0 ELSE 1 END,
                  l.created_at DESC LIMIT 200";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        $leads = $stmt->fetchAll();
        $treatments = Database::pdo()->query("SELECT slug,title FROM treatments ORDER BY sort_order,title")->fetchAll();
        $users = Database::pdo()->query("SELECT id,name FROM users WHERE active=1 ORDER BY name")->fetchAll();
        echo View::render('admin/leads/index.php', compact('leads', 'treatments', 'users') + ['pageTitle' => 'Leads']);
    }

    public static function exportLeads(): void
    {
        Auth::requireLogin();
        [$where, $params] = self::leadFilters();
        $sql = "SELECT l.id,l.created_at,l.full_name,l.phone,l.email,l.treatment_slug,l.preferred_window,l.priority,l.status,l.lost_reason,l.source_page,l.utm_source,l.utm_medium,l.utm_campaign,l.next_followup_at,l.message
                FROM leads l $where ORDER BY l.created_at DESC";
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="leads-' . gmdate('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID','Created (UTC)','Name','Phone','Email','Treatment','Preferred Window','Priority','Status','Lost Reason','Source Page','UTM Source','UTM Medium','UTM Campaign','Next Follow-up','Message']);
        foreach ($rows as $r) fputcsv($out, $r);
        fclose($out);
        exit;
    }

    private static function leadFilters(): array
    {
        $clauses = [];
        $params = [];
        $q = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $priority = trim((string)($_GET['priority'] ?? ''));
        $treatment = trim((string)($_GET['treatment'] ?? ''));
        $from = trim((string)($_GET['from'] ?? ''));
        $to = trim((string)($_GET['to'] ?? ''));
        if ($q !== '') { $clauses[] = '(l.full_name LIKE ? OR l.phone LIKE ? OR l.email LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
        if (in_array($status, ['New','Attempted Contact','Contacted','Booked','Lost'], true)) { $clauses[] = 'l.status = ?'; $params[] = $status; }
        if (in_array($priority, ['normal','high'], true)) { $clauses[] = 'l.priority = ?'; $params[] = $priority; }
        if ($treatment !== '') { $clauses[] = 'l.treatment_slug = ?'; $params[] = $treatment; }
        if ($from !== '') { $clauses[] = 'date(l.created_at) >= date(?)'; $params[] = $from; }
        if ($to !== '') { $clauses[] = 'date(l.created_at) <= date(?)'; $params[] = $to; }
        $where = $clauses ? ('WHERE ' . implode(' AND ', $clauses)) : '';
        return [$where, $params];
    }

    public static function showLead(int $id): void
    {
        Auth::requireLogin();
        $stmt = Database::pdo()->prepare("SELECT l.*, t.title AS treatment_title, u.name AS assignee_name FROM leads l LEFT JOIN treatments t ON t.slug=l.treatment_slug LEFT JOIN users u ON u.id=l.assigned_to WHERE l.id=? LIMIT 1");
        $stmt->execute([$id]);
        $lead = $stmt->fetch();
        if (!$lead) { http_response_code(404); echo 'Lead not found'; return; }
        $act = Database::pdo()->prepare("SELECT a.*, u.name AS user_name FROM lead_activities a LEFT JOIN users u ON u.id=a.user_id WHERE a.lead_id=? ORDER BY a.created_at DESC, a.id DESC");
        $act->execute([$id]);
        $activities = $act->fetchAll();
        $users = Database::pdo()->query("SELECT id,name FROM users WHERE active=1 ORDER BY name")->fetchAll();
        echo View::render('admin/leads/show.php', compact('lead', 'activities', 'users') + ['pageTitle' => 'Lead #' . $lead['id']]);
    }

    public static function updateLead(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM leads WHERE id=?');
        $stmt->execute([$id]);
        $lead = $stmt->fetch();
        if (!$lead) { http_response_code(404); echo 'Lead not found'; return; }

        $status = (string)($_POST['status'] ?? $lead['status']);
        $allowed = ['New','Attempted Contact','Contacted','Booked','Lost'];
        if (!in_array($status, $allowed, true)) $status = $lead['status'];
        $priority = ($_POST['priority'] ?? $lead['priority']) === 'high' ? 'high' : 'normal';
        $assigned = ($_POST['assigned_to'] ?? '') !== '' ? (int)$_POST['assigned_to'] : null;
        $nextFollowup = trim((string)($_POST['next_followup_at'] ?? ''));
        $lostReason = sanitize_text($_POST['lost_reason'] ?? '', 120);
        if ($status !== 'Lost') $lostReason = '';

        $upd = $pdo->prepare("UPDATE leads SET status=?, priority=?, assigned_to=?, next_followup_at=?, lost_reason=?, updated_at=datetime('now') WHERE id=?");
        $upd->execute([$status, $priority, $assigned, $nextFollowup ?: null, $lostReason ?: null, $id]);

        $changes = [];
        if ($status !== $lead['status']) $changes[] = "Status changed from {$lead['status']} to {$status}";
        if ($priority !== $lead['priority']) $changes[] = "Priority set to {$priority}";
        if ((string)$assigned !== (string)($lead['assigned_to'] ?? '')) $changes[] = "Assignment updated";
        if (($nextFollowup ?: null) !== ($lead['next_followup_at'] ?? null)) $changes[] = "Follow-up updated";
        if ($changes) {
            $act = $pdo->prepare('INSERT INTO lead_activities (lead_id, user_id, type, content) VALUES (?,?,?,?)');
            $act->execute([$id, Auth::id(), 'status_change', implode('. ', $changes) . '.']);
        }
        audit('lead_updated', 'lead', $id, ['status' => $status]);
        flash('success', 'Lead updated.');
        redirect('/admin/leads/' . $id);
    }

    public static function addLeadNote(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $note = sanitize_text($_POST['note'] ?? '', 2000);
        $type = ($_POST['type'] ?? 'note') === 'call' ? 'call' : 'note';
        if ($note === '') { flash('error', 'Note cannot be empty.'); redirect('/admin/leads/' . $id); }
        $stmt = Database::pdo()->prepare('INSERT INTO lead_activities (lead_id, user_id, type, content) VALUES (?,?,?,?)');
        $stmt->execute([$id, Auth::id(), $type, $note]);
        $upd = Database::pdo()->prepare("UPDATE leads SET updated_at=datetime('now') WHERE id=?");
        $upd->execute([$id]);
        audit('lead_note_added', 'lead', $id);
        flash('success', 'Note added.');
        redirect('/admin/leads/' . $id);
    }

    public static function appointments(): void
    {
        Auth::requireLogin();
        $status = trim((string)($_GET['status'] ?? ''));
        $params = [];
        $where = '';
        if (in_array($status, ['Pending','Confirmed','Cancelled','Attended'], true)) {
            $where = 'WHERE a.status = ?';
            $params[] = $status;
        }
        $stmt = Database::pdo()->prepare("SELECT a.*, t.title AS treatment_title, p.name AS practitioner_name, l.id AS lead_id
            FROM appointments a
            LEFT JOIN treatments t ON t.slug=a.treatment_slug
            LEFT JOIN practitioners p ON p.id=a.practitioner_id
            LEFT JOIN leads l ON l.id=a.lead_id
            $where
            ORDER BY CASE WHEN a.status IN ('Pending','Confirmed') THEN 0 ELSE 1 END, a.preferred_date, a.preferred_time
            LIMIT 200");
        $stmt->execute($params);
        $appointments = $stmt->fetchAll();
        echo View::render('admin/appointments.php', compact('appointments', 'status') + ['pageTitle' => 'Appointments']);
    }

    public static function updateAppointment(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id=?');
        $stmt->execute([$id]);
        $a = $stmt->fetch();
        if (!$a) { http_response_code(404); echo 'Appointment not found'; return; }
        $status = (string)($_POST['status'] ?? $a['status']);
        if (!in_array($status, ['Pending','Confirmed','Cancelled','Attended'], true)) $status = $a['status'];

        // Reject confirmation if another active appointment holds the slot
        if ($status === 'Confirmed' && $a['status'] === 'Pending') {
            $chk = $pdo->prepare("SELECT id FROM appointments WHERE preferred_date=? AND preferred_time=? AND status='Confirmed' AND id != ?");
            $chk->execute([$a['preferred_date'], $a['preferred_time'], $id]);
            if ($chk->fetch()) {
                flash('error', 'Another confirmed appointment already holds this time slot.');
                redirect('/admin/appointments');
            }
        }

        $pdo->prepare("UPDATE appointments SET status=?, updated_at=datetime('now') WHERE id=?")->execute([$status, $id]);
        if ($a['lead_id'] && $status !== $a['status']) {
            $pdo->prepare('INSERT INTO lead_activities (lead_id, user_id, type, content) VALUES (?,?,?,?)')
                ->execute([(int)$a['lead_id'], Auth::id(), 'status_change', "Appointment #{$id} status changed from {$a['status']} to {$status}."]);
        }
        audit('appointment_updated', 'appointment', $id, ['status' => $status]);
        flash('success', 'Appointment status updated.');
        redirect('/admin/appointments');
    }
}
