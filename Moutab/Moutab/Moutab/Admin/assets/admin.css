/* =====================================================
   ADMIN PANEL
===================================================== */

:root {
  --ad-brand: #b32a65;
  --ad-brand-2: #9a2457;
  --ad-text: #1f1a1e;
  --ad-muted: #7a7080;
  --ad-bg: #f5f5f7;
  --ad-card: #ffffff;
  --ad-border: #e5e5ec;
  --ad-dark: #1c1c21;
  --ad-sidebar: #16131a;
  --ad-sidebar-hover: #26222d;
  --ad-sidebar-active: #b32a65;
  --ad-success: #27ae60;
  --ad-warning: #f39c12;
  --ad-danger: #c0392b;
  --ad-info: #3498db;
}

* { box-sizing: border-box; }

body {
  font-family: IRANYekanX, Tahoma, sans-serif;
  margin: 0;
  background: var(--ad-bg);
  color: var(--ad-text);
  font-size: 14px;
}

a { color: inherit; text-decoration: none; }

/* ═══════════════════════════════════════════════════════
   LAYOUT
═══════════════════════════════════════════════════════ */
.admin-layout {
  display: grid;
  grid-template-columns: 240px 1fr;
  min-height: 100vh;
}

/* ═══════════════════════════════════════════════════════
   SIDEBAR
═══════════════════════════════════════════════════════ */
.admin-sidebar {
  background: var(--ad-sidebar);
  color: #e8e0e5;
  padding: 20px 0;
  position: sticky;
  top: 0;
  height: 100vh;
  overflow-y: auto;
}

.admin-brand {
  padding: 0 20px 22px;
  margin-bottom: 16px;
  border-bottom: 1px solid rgba(255, 255, 255, .08);
}

.admin-brand-name {
  font-size: 1.1rem;
  font-weight: 900;
  color: #ff8db1;
  letter-spacing: -.3px;
}

.admin-brand-sub {
  font-size: .6rem;
  letter-spacing: 3px;
  color: #8a8089;
  margin-top: 4px;
  font-weight: 700;
}

.admin-user-box {
  padding: 12px 20px;
  margin-bottom: 12px;
}

.admin-user-box .name {
  font-size: .88rem;
  font-weight: 700;
  color: #f8f4f7;
}

.admin-user-box .role {
  font-size: .72rem;
  color: #8a8089;
  margin-top: 3px;
}

.admin-nav {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 0 10px;
}

.admin-nav a {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 11px 14px;
  border-radius: 10px;
  color: #c9c0c9;
  font-size: .86rem;
  font-weight: 600;
  transition: 0.2s ease;
  position: relative;
}

.admin-nav a:hover {
  background: var(--ad-sidebar-hover);
  color: #fff;
}

.admin-nav a.active {
  background: var(--ad-sidebar-active);
  color: #fff;
  box-shadow: 0 6px 14px -6px rgba(179, 42, 101, .6);
}

.admin-nav a svg {
  width: 18px;
  height: 18px;
  stroke: currentColor;
  fill: none;
  stroke-width: 1.8;
  stroke-linecap: round;
  stroke-linejoin: round;
  flex-shrink: 0;
}

.admin-nav .badge {
  margin-right: auto;
  background: var(--ad-brand);
  color: #fff;
  font-size: .66rem;
  padding: 1px 8px 2px;
  border-radius: 999px;
  font-weight: 800;
  font-feature-settings: "ss02";
}

.admin-nav a.active .badge {
  background: rgba(255, 255, 255, .25);
}

.admin-nav-divider {
  height: 1px;
  background: rgba(255, 255, 255, .08);
  margin: 12px 4px;
}

.admin-nav .nav-danger:hover {
  background: #2a1a1f;
  color: #ff8ea4;
}

/* ═══════════════════════════════════════════════════════
   MAIN
═══════════════════════════════════════════════════════ */
.admin-main {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.admin-topbar {
  background: var(--ad-card);
  padding: 16px 28px;
  border-bottom: 1px solid var(--ad-border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  position: sticky;
  top: 0;
  z-index: 50;
}

.admin-topbar h1 {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 800;
  color: var(--ad-text);
}

.admin-topbar .actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 9px 18px;
  border: 0;
  border-radius: 10px;
  font-family: inherit;
  font-size: .84rem;
  font-weight: 700;
  cursor: pointer;
  text-decoration: none;
  transition: 0.2s ease;
  white-space: nowrap;
}

.btn-primary {
  background: var(--ad-brand);
  color: #fff;
}
.btn-primary:hover { background: var(--ad-brand-2); transform: translateY(-1px); }

.btn-secondary {
  background: #f0f0f4;
  color: var(--ad-text);
}
.btn-secondary:hover { background: #e5e5ec; }

.btn-danger {
  background: #fee;
  color: var(--ad-danger);
}
.btn-danger:hover { background: var(--ad-danger); color: #fff; }

.btn-sm {
  padding: 6px 12px;
  font-size: .78rem;
}

.admin-content {
  padding: 24px 28px 60px;
  flex: 1;
}

/* ═══════════════════════════════════════════════════════
   FLASH
═══════════════════════════════════════════════════════ */
.admin-flash {
  padding: 14px 18px;
  border-radius: 12px;
  margin-bottom: 20px;
  font-size: .88rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 10px;
}

.admin-flash.success {
  background: #e8f8ee;
  color: #1a7a3f;
  border: 1px solid #b8e6c7;
}
.admin-flash.error {
  background: #fff1f4;
  color: #a01638;
  border: 1px solid #ffd4dd;
}
.admin-flash.warning {
  background: #fff8e1;
  color: #a57500;
  border: 1px solid #f5e0a0;
}

/* ═══════════════════════════════════════════════════════
   CARDS
═══════════════════════════════════════════════════════ */
.card {
  background: var(--ad-card);
  border-radius: 16px;
  padding: 22px;
  border: 1px solid var(--ad-border);
  margin-bottom: 20px;
}

.card-title {
  margin: 0 0 18px;
  font-size: 1rem;
  font-weight: 800;
  color: var(--ad-text);
  padding-bottom: 14px;
  border-bottom: 1px solid var(--ad-border);
}

/* ═══════════════════════════════════════════════════════
   STATS GRID
═══════════════════════════════════════════════════════ */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.stat-box {
  background: var(--ad-card);
  border: 1px solid var(--ad-border);
  border-radius: 16px;
  padding: 22px 20px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  transition: 0.25s ease;
  position: relative;
  overflow: hidden;
}

.stat-box::before {
  content: "";
  position: absolute;
  top: 0;
  right: 0;
  width: 4px;
  height: 100%;
  background: var(--ad-brand);
}

.stat-box:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 26px -12px rgba(0, 0, 0, .15);
}

.stat-box .icon {
  font-size: 1.8rem;
  margin-bottom: 8px;
  line-height: 1;
}

.stat-box .value {
  font-size: 1.7rem;
  font-weight: 900;
  color: var(--ad-text);
  font-feature-settings: "ss02";
  line-height: 1;
}

.stat-box .label {
  font-size: .8rem;
  color: var(--ad-muted);
  font-weight: 600;
}

.stat-box.spent::before { background: var(--ad-success); }
.stat-box.pending::before { background: var(--ad-warning); }
.stat-box.info::before { background: var(--ad-info); }

/* ═══════════════════════════════════════════════════════
   TABLES
═══════════════════════════════════════════════════════ */
.admin-table-wrap {
  overflow-x: auto;
  margin: 0 -22px;
  padding: 0 22px;
}

.admin-table {
  width: 100%;
  border-collapse: collapse;
  font-size: .86rem;
}

.admin-table th {
  text-align: right;
  padding: 12px 12px;
  background: #fafafa;
  font-size: .78rem;
  color: var(--ad-muted);
  border-bottom: 1px solid var(--ad-border);
  font-weight: 700;
  white-space: nowrap;
}

.admin-table td {
  padding: 14px 12px;
  border-bottom: 1px solid #f0f0f0;
  color: var(--ad-text);
  vertical-align: middle;
}

.admin-table tr:hover td {
  background: #fafafa;
}

.admin-table tr:last-child td { border-bottom: none; }

.admin-table img.thumb {
  width: 52px;
  height: 52px;
  border-radius: 10px;
  object-fit: contain;
  background: #fafafa;
  padding: 5px;
  display: block;
}

.admin-table .no-img {
  width: 52px;
  height: 52px;
  border-radius: 10px;
  background: #f0f0f0;
  display: grid;
  place-items: center;
  color: #bbb;
  font-size: .7rem;
}

/* badges */
.badge-status {
  display: inline-block;
  padding: 3px 10px 4px;
  border-radius: 999px;
  font-size: .72rem;
  font-weight: 700;
  white-space: nowrap;
}
.badge-status.on {
  background: #e8f8ee;
  color: #1a7a3f;
}
.badge-status.off {
  background: #fee;
  color: #c0392b;
}

/* ═══════════════════════════════════════════════════════
   EMPTY
═══════════════════════════════════════════════════════ */
.admin-empty {
  text-align: center;
  padding: 60px 20px;
  background: var(--ad-card);
  border: 1px dashed var(--ad-border);
  border-radius: 16px;
}
.admin-empty .icon {
  font-size: 3rem;
  opacity: .35;
  margin-bottom: 12px;
}
.admin-empty p {
  color: var(--ad-muted);
  margin: 0 0 18px;
  font-size: .9rem;
}

/* ═══════════════════════════════════════════════════════
   RESPONSIVE
═══════════════════════════════════════════════════════ */
@media (max-width: 900px) {
  .admin-layout {
    grid-template-columns: 1fr;
  }

  .admin-sidebar {
    position: fixed;
    top: 0;
    right: -280px;
    width: 260px;
    z-index: 999;
    transition: right .3s ease;
    box-shadow: -10px 0 40px rgba(0, 0, 0, .3);
  }

  .admin-sidebar.is-open {
    right: 0;
  }

  .admin-topbar {
    padding: 12px 16px;
  }

  .admin-topbar h1 {
    font-size: 1rem;
  }

  .admin-content {
    padding: 16px 16px 40px;
  }

  .admin-menu-toggle {
    display: flex !important;
  }
}

.admin-menu-toggle {
  display: none;
  width: 38px;
  height: 38px;
  border: 0;
  background: #f0f0f4;
  border-radius: 10px;
  cursor: pointer;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  gap: 4px;
}

.admin-menu-toggle span {
  display: block;
  width: 18px;
  height: 2px;
  background: var(--ad-text);
  border-radius: 2px;
}
</style>