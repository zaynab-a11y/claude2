// Lorphic SEO Dashboard - App JS

// Sidebar toggle for mobile
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('show');
}

// Switch client (admin only)
function switchClient(clientId) {
    const params = new URLSearchParams(window.location.search);
    if (clientId) {
        params.set('client_id', clientId);
    } else {
        params.delete('client_id');
    }
    // Save to server session
    fetch('/lorphic/api/switch_client.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ client_id: clientId })
    }).then(() => window.location.reload());
}

// Modal helpers
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
    }
});

// Tab switching
function switchTab(tabGroup, tabName) {
    // Hide all panels
    document.querySelectorAll('[data-tab-group="' + tabGroup + '"]').forEach(el => {
        el.classList.remove('active');
        el.style.display = 'none';
    });
    // Deactivate all buttons
    document.querySelectorAll('[data-tab-btn="' + tabGroup + '"]').forEach(btn => {
        btn.classList.remove('active');
    });
    // Show target panel
    const panel = document.getElementById(tabGroup + '-' + tabName);
    if (panel) { panel.style.display = 'block'; panel.classList.add('active'); }
    // Activate button
    const btn = document.querySelector('[data-tab-btn="' + tabGroup + '"][data-tab="' + tabName + '"]');
    if (btn) btn.classList.add('active');
}

// Default chart colors
const chartColors = {
    teal: '#14B8A6',
    tealAlpha: 'rgba(20,184,166,0.15)',
    orange: '#F97316',
    orangeAlpha: 'rgba(249,115,22,0.15)',
    purple: '#8B5CF6',
    gray: '#9CA3AF',
    grid: 'rgba(51,65,85,0.6)',
    text: '#9CA3AF'
};

// Default chart options
function getChartDefaults() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: {
                    color: chartColors.text,
                    font: { size: 12 },
                    boxWidth: 12,
                    padding: 16
                }
            },
            tooltip: {
                backgroundColor: '#1E293B',
                borderColor: '#334155',
                borderWidth: 1,
                titleColor: '#fff',
                bodyColor: '#9CA3AF',
                padding: 10
            }
        },
        scales: {
            x: {
                grid: { color: chartColors.grid },
                ticks: { color: chartColors.text, font: { size: 11 } }
            },
            y: {
                grid: { color: chartColors.grid },
                ticks: { color: chartColors.text, font: { size: 11 } }
            }
        }
    };
}

// Format number display
function fmtNum(n) {
    if (n >= 1e6) return (n / 1e6).toFixed(1) + 'M';
    if (n >= 1e3) return (n / 1e3).toFixed(1) + 'K';
    return n;
}

// Notification toast
function showToast(msg, type = 'success') {
    const toast = document.createElement('div');
    toast.style.cssText = `
        position:fixed;bottom:24px;right:24px;
        background:${type === 'success' ? '#1E293B' : '#7f1d1d'};
        border:1px solid ${type === 'success' ? '#14B8A6' : '#ef4444'};
        color:white;padding:12px 20px;border-radius:10px;
        font-size:14px;z-index:9999;box-shadow:0 4px 20px rgba(0,0,0,0.4);
        animation:slideIn .3s ease;
    `;
    toast.textContent = msg;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3500);
}

// Init overlay for mobile
document.addEventListener('DOMContentLoaded', function() {
    // Add overlay div if not exists
    if (!document.getElementById('overlay')) {
        const overlay = document.createElement('div');
        overlay.id = 'overlay';
        overlay.className = 'overlay';
        overlay.onclick = toggleSidebar;
        document.body.appendChild(overlay);
    }
});

// Animate stat numbers on load
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[data-count]').forEach(el => {
        const target = parseFloat(el.dataset.count);
        const isFloat = el.dataset.float === '1';
        let current = 0;
        const step = target / 40;
        const timer = setInterval(() => {
            current += step;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            el.textContent = isFloat ? current.toFixed(1) : Math.floor(fmtNum(current)).toString();
        }, 20);
    });
});

// CSS animation
const style = document.createElement('style');
style.textContent = `
@keyframes slideIn {
  from { transform: translateY(20px); opacity: 0; }
  to { transform: translateY(0); opacity: 1; }
}
`;
document.head.appendChild(style);
