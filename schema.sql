-- Accounting Journal Management System (AJMS) - Cloudflare D1 (SQLite) Schema
-- NOTE: Do NOT wrap in BEGIN TRANSACTION / COMMIT (Cloudflare D1 manages transactions automatically).

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  firstname TEXT NOT NULL,
  middlename TEXT DEFAULT NULL,
  lastname TEXT NOT NULL,
  username TEXT NOT NULL UNIQUE,
  password TEXT NOT NULL,
  avatar TEXT DEFAULT NULL,
  last_login TEXT DEFAULT NULL,
  type INTEGER NOT NULL DEFAULT 2 CHECK (type IN (1, 2)),
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_added TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS system_info (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  meta_field TEXT NOT NULL UNIQUE,
  meta_value TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS group_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  description TEXT NOT NULL DEFAULT '',
  type INTEGER NOT NULL DEFAULT 1 CHECK (type IN (1, 2)),
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  delete_flag INTEGER NOT NULL DEFAULT 0 CHECK (delete_flag IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS account_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  description TEXT NOT NULL DEFAULT '',
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  delete_flag INTEGER NOT NULL DEFAULT 0 CHECK (delete_flag IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS journal_entries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT NOT NULL UNIQUE,
  journal_date TEXT NOT NULL,
  description TEXT NOT NULL DEFAULT '',
  user_id INTEGER DEFAULT NULL,
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS journal_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  journal_id INTEGER NOT NULL,
  account_id INTEGER NOT NULL,
  group_id INTEGER NOT NULL,
  amount REAL NOT NULL DEFAULT 0 CHECK (amount >= 0),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (journal_id) REFERENCES journal_entries(id) ON DELETE CASCADE,
  FOREIGN KEY (account_id) REFERENCES account_list(id) ON DELETE CASCADE,
  FOREIGN KEY (group_id) REFERENCES group_list(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_group_list_active ON group_list (delete_flag, status);
CREATE INDEX IF NOT EXISTS idx_account_list_active ON account_list (delete_flag, status);
CREATE INDEX IF NOT EXISTS idx_journal_entries_date ON journal_entries (journal_date);
CREATE INDEX IF NOT EXISTS idx_journal_entries_user ON journal_entries (user_id);
CREATE INDEX IF NOT EXISTS idx_journal_items_journal ON journal_items (journal_id);
CREATE INDEX IF NOT EXISTS idx_journal_items_account ON journal_items (account_id);
CREATE INDEX IF NOT EXISTS idx_journal_items_group ON journal_items (group_id);

-- Seed system_info
INSERT OR IGNORE INTO system_info (id, meta_field, meta_value) VALUES
  (1, 'name', 'Accounting Journal Management System'),
  (2, 'short_name', 'AJMS - PHP'),
  (3, 'logo', 'uploads/logo-1643680475.png'),
  (4, 'user_avatar', 'uploads/user_avatar.jpg'),
  (5, 'cover', 'uploads/cover-1643680511.png'),
  (6, 'email', 'info@xyzcompany.com'),
  (7, 'contact', '09854698789 / 78945632'),
  (8, 'from_time', '09:00'),
  (9, 'to_time', '18:00'),
  (10, 'address', 'XYZ Street, Business District, 2306');

-- Seed users (bcrypt hashes: admin / admin123, cblake / staff123)
INSERT OR IGNORE INTO users (id, firstname, middlename, lastname, username, password, avatar, last_login, type, status, date_added, date_updated) VALUES
  (1, 'Administrator', NULL, 'Admin', 'admin', '$2y$10$8OJLvwR3F4SxOZNmCC4IXec2092uoikHSGhZ0bHFqvfKgjaV9k1nu', 'uploads/avatar-1.png', NULL, 1, 1, '2026-12-20 09:00:00', '2026-12-29 10:00:00'),
  (2, 'Claire', NULL, 'Blake', 'cblake', '$2y$10$gIC6O85vxMlUfvty08fauuuxBTVmh2f6S9.dA2F2QcR.jc9PVI88a', 'uploads/avatar-5.png', NULL, 2, 1, '2026-12-22 10:30:00', '2026-12-29 10:00:00');

-- Seed group_list (1 = Debit, 2 = Credit)
INSERT OR IGNORE INTO group_list (id, name, description, type, status, delete_flag, date_created, date_updated) VALUES
  (1, 'Assets', 'The cash, inventory, and other resources you own.', 1, 1, 0, '2026-12-20 09:56:35', '2026-12-20 09:56:58'),
  (2, 'Revenue', 'Cash coming into your business through sales and other types of payments.', 2, 1, 0, '2026-12-20 09:57:45', NULL),
  (3, 'Expenses', 'The amount spent on services and items like payroll, utility bills, and contractor fees.', 1, 1, 0, '2026-12-20 09:58:09', '2026-12-20 09:59:13'),
  (4, 'Liabilities', 'The money you still owe on loans, debts, and other obligations.', 2, 1, 0, '2026-12-20 09:58:34', NULL),
  (5, 'Equity', 'How much is remaining after you subtract liabilities from assets.', 2, 1, 0, '2026-12-20 09:59:05', NULL),
  (6, 'Dividend', 'Income that shareholders of corporations receive for each share of stock they hold.', 1, 1, 0, '2026-12-20 10:00:13', NULL);

-- Seed account_list
INSERT OR IGNORE INTO account_list (id, name, description, status, delete_flag, date_created) VALUES
  (1, 'Cash', 'Cash on hand and in bank', 1, 0, '2026-12-20 10:09:26'),
  (2, 'Petty Cash', 'Small cash fund for minor expenses', 1, 0, '2026-12-20 10:09:40'),
  (3, 'Cash Equivalents', 'Short-term highly liquid investments', 1, 0, '2026-12-20 10:09:56'),
  (4, 'Accounts Receivable', 'Amounts owed by customers', 1, 0, '2026-12-20 10:10:22'),
  (5, 'Interest Receivable', 'Accrued interest income', 1, 0, '2026-12-20 10:10:57'),
  (6, 'Office Supplies', 'Office consumables and stationery', 1, 0, '2026-12-20 10:11:13'),
  (7, 'Accounts Payable', 'Amounts owed to suppliers', 1, 0, '2026-12-20 10:11:55'),
  (8, 'Insurance Payable', 'Accrued insurance obligations', 1, 0, '2026-12-20 10:12:07'),
  (9, 'Interest Payable', 'Accrued interest obligations', 1, 0, '2026-12-20 10:12:20'),
  (10, 'Legal Fees Payable', 'Outstanding legal service fees', 1, 0, '2026-12-20 10:12:35'),
  (11, 'Office Salaries Payable', 'Unpaid office staff salaries', 1, 0, '2026-12-20 10:12:51'),
  (12, 'Salaries Payable', 'General accrued salaries', 1, 0, '2026-12-20 10:13:03'),
  (13, 'Wages Payable', 'Accrued hourly wages', 1, 0, '2026-12-20 10:13:24'),
  (14, 'Owner’s Capital', 'Owner equity contribution', 1, 0, '2026-12-20 10:13:54'),
  (15, 'Owner’s Withdrawals', 'Owner drawings from equity', 1, 0, '2026-12-20 10:14:04'),
  (16, 'Common Stock, Par Value', 'Common stock at par value', 1, 0, '2026-12-20 10:14:25'),
  (17, 'Common stock, no par value', 'Common stock without par value', 1, 0, '2026-12-20 10:14:34'),
  (18, 'Common stock dividend distributable', 'Declared stock dividends payable', 1, 0, '2026-12-20 10:14:50'),
  (19, 'Paid-in capital in excess of par value, Common stock', 'Additional paid-in capital above par', 1, 0, '2026-12-20 10:15:02'),
  (20, 'Paid-in capital in excess of stated value, No-par common stock', 'Additional paid-in capital above stated value', 1, 0, '2026-12-20 10:15:11'),
  (21, 'Retained earnings', 'Accumulated undistributed earnings', 1, 0, '2026-12-20 10:15:31'),
  (22, 'Cash dividends', 'Cash dividends distributed', 1, 0, '2026-12-20 10:15:44'),
  (23, 'Stock dividends', 'Stock dividends distributed', 1, 0, '2026-12-20 10:15:58'),
  (24, 'Treasury stock, Common', 'Repurchased common shares', 1, 0, '2026-12-20 10:16:48'),
  (25, 'Unrealized gain-Equity', 'Unrealized gains in equity', 1, 0, '2026-12-20 10:16:57'),
  (26, 'Unrealized loss-Equity', 'Unrealized losses in equity', 1, 0, '2026-12-20 10:17:05'),
  (27, 'Fees earned from product one', 'Revenue from primary product', 1, 0, '2026-12-20 10:17:27'),
  (28, 'Fees earned from product two', 'Revenue from secondary product', 1, 0, '2026-12-20 10:17:43'),
  (29, 'Service revenue one', 'Revenue from consulting services', 1, 0, '2026-12-20 10:17:55'),
  (30, 'Service revenue two', 'Revenue from maintenance services', 1, 0, '2026-12-20 10:18:04'),
  (31, 'Commissions earned', 'Commission revenue earned', 1, 0, '2026-12-20 10:18:14'),
  (32, 'Rent revenue', 'Rental income earned', 1, 0, '2026-12-20 10:18:26'),
  (33, 'Dividends revenue', 'Dividend income from investments', 1, 0, '2026-12-20 10:18:40'),
  (34, 'Interest revenue', 'Interest income earned', 1, 0, '2026-12-20 10:19:03'),
  (35, 'Sinking fund earnings', 'Earnings from sinking fund investments', 1, 0, '2026-12-20 11:41:57'),
  (36, 'Amortization expense', 'Amortization of intangible assets', 1, 0, '2026-12-20 11:42:08'),
  (37, 'Depletion expense', 'Depletion of natural resources', 1, 0, '2026-12-20 11:42:16'),
  (38, 'Depreciation expense-Automobiles', 'Depreciation on company vehicles', 1, 0, '2026-12-20 11:42:25'),
  (39, 'Depreciation expense-Building', 'Depreciation on buildings', 1, 0, '2026-12-20 11:42:34'),
  (40, 'Depreciation expense-Furniture', 'Depreciation on office furniture', 1, 0, '2026-12-20 11:43:02'),
  (41, 'Office salaries expense', 'Salaries for office personnel', 1, 0, '2026-12-20 11:43:12'),
  (42, 'Sales salaries expense', 'Salaries for sales team', 1, 0, '2026-12-20 11:43:21'),
  (43, 'Salaries expense', 'General staff salaries expense', 1, 0, '2026-12-20 11:43:31'),
  (44, 'Income taxes expense', 'Corporate income tax expense', 1, 0, '2026-12-20 11:43:44'),
  (45, 'Warranty expense', 'Product warranty costs', 1, 0, '2026-12-20 11:44:01'),
  (46, 'Utilities expense', 'Electricity, water, and internet bills', 1, 0, '2026-12-20 11:44:10'),
  (47, 'Selling expense', 'Marketing and sales expenses', 1, 0, '2026-12-20 11:44:23');

-- Seed balanced journal_entries (current December 2026 dates)
INSERT OR IGNORE INTO journal_entries (id, code, journal_date, description, user_id, date_created) VALUES
  (1, '202612-00001', '2026-12-26', 'Initial Owner Capital Investment', 1, '2026-12-26 10:00:00'),
  (2, '202612-00002', '2026-12-27', 'Accrued Office Salaries', 1, '2026-12-27 14:30:00'),
  (3, '202612-00003', '2026-12-28', 'Commission Revenue Billed to Client', 2, '2026-12-28 11:15:00'),
  (4, '202612-00004', '2026-12-29', 'Accrued Office Utilities Bill', 1, '2026-12-29 09:45:00');

-- Seed balanced journal_items
-- Entry 1: Cash (Asset/Debit 15000) vs Owner's Capital (Equity/Credit 15000)
INSERT OR IGNORE INTO journal_items (id, journal_id, account_id, group_id, amount, date_created) VALUES
  (1, 1, 1, 1, 15000, '2026-12-26 10:00:00'),
  (2, 1, 14, 5, 15000, '2026-12-26 10:00:00'),
-- Entry 2: Office Salaries Expense (Debit 5000) vs Office Salaries Payable (Credit 5000)
  (3, 2, 41, 3, 5000, '2026-12-27 14:30:00'),
  (4, 2, 11, 4, 5000, '2026-12-27 14:30:00'),
-- Entry 3: Accounts Receivable (Debit 8000) vs Commissions Earned (Credit 5000 + 3000)
  (5, 3, 31, 2, 5000, '2026-12-28 11:15:00'),
  (6, 3, 31, 2, 3000, '2026-12-28 11:15:00'),
  (7, 3, 4, 1, 8000, '2026-12-28 11:15:00'),
-- Entry 4: Utilities Expense (Debit 1200) vs Accounts Payable (Credit 1200)
  (8, 4, 46, 3, 1200, '2026-12-29 09:45:00'),
  (9, 4, 7, 4, 1200, '2026-12-29 09:45:00');
