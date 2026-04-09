<?php

function formatNumber(float $num): string {
    if ($num >= 1000000) return round($num / 1000000, 1) . 'M';
    if ($num >= 1000) return round($num / 1000, 1) . 'K';
    return number_format($num);
}

function formatCtr(float $ctr): string {
    return number_format($ctr, 2) . '%';
}

function formatPosition(float $pos): string {
    return number_format($pos, 1);
}

function getChangeClass(float $change, bool $lowerIsBetter = false): string {
    if ($change == 0) return 'neutral';
    if ($lowerIsBetter) {
        return $change < 0 ? 'positive' : 'negative';
    }
    return $change > 0 ? 'positive' : 'negative';
}

function getChangeIcon(float $change, bool $lowerIsBetter = false): string {
    if ($change == 0) return '–';
    if ($lowerIsBetter) {
        return $change < 0 ? '↑' : '↓';
    }
    return $change > 0 ? '↑' : '↓';
}

function getActivityIcon(string $type): string {
    $icons = [
        'backlink'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>',
        'technical' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/></svg>',
        'content'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14,2 14,8 20,8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10,9 9,9 8,9"/></svg>',
        'report'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/></svg>',
        'other'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
    ];
    return $icons[$type] ?? $icons['other'];
}

function getActivityColor(string $type): string {
    $colors = [
        'backlink'  => '#14B8A6',
        'technical' => '#F97316',
        'content'   => '#8B5CF6',
        'report'    => '#3B82F6',
        'other'     => '#9CA3AF',
    ];
    return $colors[$type] ?? '#9CA3AF';
}

function timeAgo(string $datetime): string {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->d == 0) {
        if ($diff->h == 0) return $diff->i . ' min ago';
        return $diff->h . ' hr' . ($diff->h > 1 ? 's' : '') . ' ago';
    }
    if ($diff->d < 7) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->d < 30) return ceil($diff->d / 7) . ' week' . (ceil($diff->d / 7) > 1 ? 's' : '') . ' ago';
    return $ago->format('M j, Y');
}

function getMonthName(int $month): string {
    return DateTime::createFromFormat('!m', $month)->format('F');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
