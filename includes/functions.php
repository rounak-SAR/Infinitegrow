<?php
// ============================================================
// includes/functions.php — General Helpers
// ============================================================

define('BASE_URL', 'http://localhost/Infinitegrow'); // Change for production
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('MIN_DEPOSIT', 500);
define('MAX_DEPOSIT', 5000);
define('MIN_WITHDRAWAL', 200);

// ── Generate unique referral code ──────────────────────────
function generate_referral_code(PDO $pdo): string {
    do {
        $code = 'IG-' . strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6));
        $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ?");
        $stmt->execute([$code]);
    } while ($stmt->fetch());
    return $code;
}

// ── Generate a strong random password ─────────────────────
function generate_password(int $length = 10): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789@#$';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $password;
}

// ── Format currency ────────────────────────────────────────
function fmt_inr(float $amount): string {
    return '₹' . number_format($amount, 2);
}

// ── Safe HTML output ───────────────────────────────────────
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// ── Upload screenshot ──────────────────────────────────────
function upload_screenshot(array $file): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false; // 5MB max

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'dep_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename)) {
        return $filename;
    }
    return false;
}

// ── Find the next available binary slot for a given root ──
// Returns ['parent_id' => X, 'position' => 'left'|'right']
function find_binary_slot(PDO $pdo, int $root_id): array {
    // BFS traversal — level-order scan to find first empty slot
    $queue = [$root_id];
    while (!empty($queue)) {
        $current = array_shift($queue);
        $stmt = $pdo->prepare("SELECT id, position FROM users WHERE parent_id = ? ORDER BY position ASC");
        $stmt->execute([$current]);
        $children = $stmt->fetchAll();

        $positions = array_column($children, 'position');

        if (!in_array('left', $positions)) {
            return ['parent_id' => $current, 'position' => 'left'];
        }
        if (!in_array('right', $positions)) {
            return ['parent_id' => $current, 'position' => 'right'];
        }
        // Both slots filled — add children to queue for next level
        foreach ($children as $child) {
            $queue[] = $child['id'];
        }
    }
    return ['parent_id' => $root_id, 'position' => 'left']; // fallback
}

// ── Build tree JSON for D3.js ──────────────────────────────
function build_tree_node(PDO $pdo, int $user_id, int $depth = 0, int $max_depth = 5): ?array {
    if ($depth > $max_depth) return null;

    $stmt = $pdo->prepare("SELECT id, username, full_name, total_invested, status FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) return null;

    // Get team stats for display
    $stats = $pdo->prepare("SELECT left_team_count, right_team_count, left_business, right_business FROM users WHERE id = ?");
    $stats->execute([$user_id]);
    $s = $stats->fetch();

    $stmt2 = $pdo->prepare("SELECT id, position FROM users WHERE parent_id = ?");
    $stmt2->execute([$user_id]);
    $children_rows = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    $children_map = [];
    foreach ($children_rows as $row) {
        $children_map[$row['position']] = $row['id'];
    }

    $node = [
        'id'       => $user['id'],
        'name'     => $user['username'],
        'fullName' => $user['full_name'] ?: $user['username'],
        'invested' => (float)$user['total_invested'],
        'status'   => $user['status'],
        'leftC'    => (int)($s['left_team_count'] ?? 0),
        'rightC'   => (int)($s['right_team_count'] ?? 0),
        'leftB'    => (float)($s['left_business'] ?? 0),
        'rightB'   => (float)($s['right_business'] ?? 0),
        'children' => [],
    ];

    if ($depth < $max_depth) {
        // Left
        if (isset($children_map['left'])) {
            $node['children'][] = build_tree_node($pdo, $children_map['left'], $depth + 1, $max_depth);
        } else {
            $node['children'][] = ['name' => 'Empty Left', 'status' => 'empty', 'children' => []];
        }

        // Right
        if (isset($children_map['right'])) {
            $node['children'][] = build_tree_node($pdo, $children_map['right'], $depth + 1, $max_depth);
        } else {
            $node['children'][] = ['name' => 'Empty Right', 'status' => 'empty', 'children' => []];
        }
        
        // If both are empty, we can just collapse it by removing them
        if ($node['children'][0]['status'] === 'empty' && $node['children'][1]['status'] === 'empty') {
            $node['children'] = [];
        }
    }

    return $node;
}

// ── Get all ancestors of a user (path to root) ────────────
function get_ancestors(PDO $pdo, int $user_id): array {
    $ancestors = [];
    $current = $user_id;
    $limit = 50;
    while ($current && $limit-- > 0) {
        $stmt = $pdo->prepare("SELECT parent_id, position FROM users WHERE id = ?");
        $stmt->execute([$current]);
        $row = $stmt->fetch();
        if (!$row || !$row['parent_id']) break;
        $ancestors[] = ['parent_id' => $row['parent_id'], 'child_id' => $current, 'position' => $row['position']];
        $current = $row['parent_id'];
    }
    return $ancestors;
}

// ── Timeago helper ─────────────────────────────────────────
function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hrs ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('d M Y', strtotime($datetime));
}

// ── Status badge HTML ─────────────────────────────────────
function status_badge(string $status): string {
    $map = [
        'pending'  => 'badge-warning',
        'approved' => 'badge-success',
        'rejected' => 'badge-danger',
        'active'   => 'badge-success',
        'inactive' => 'badge-secondary',
    ];
    $cls = $map[$status] ?? 'badge-secondary';
    return "<span class=\"badge {$cls}\">" . ucfirst($status) . "</span>";
}

