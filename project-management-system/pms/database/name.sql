-- ============================================
--  Project Management System — FULL DATABASE
--  Single file import for phpMyAdmin
--  Go to phpMyAdmin > SQL tab > paste > Go
-- ============================================

CREATE DATABASE IF NOT EXISTS pms_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE pms_db;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================
-- CORE TABLES
-- ============================================

CREATE TABLE IF NOT EXISTS admin (
    admin_id           INT AUTO_INCREMENT PRIMARY KEY,
    username           VARCHAR(100) NOT NULL UNIQUE,
    password           VARCHAR(255) NOT NULL,
    two_factor_enabled TINYINT(1)   DEFAULT 1,
    created_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS client (
    client_id      INT AUTO_INCREMENT PRIMARY KEY,
    client_name    VARCHAR(150) NOT NULL,
    contact_person VARCHAR(150),
    email          VARCHAR(150) NOT NULL UNIQUE,
    phone          VARCHAR(30),
    address        TEXT,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS department (
    dept_id    INT AUTO_INCREMENT PRIMARY KEY,
    dept_name  VARCHAR(100) NOT NULL,
    location   VARCHAR(150),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS manager (
    manager_id INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    phone      VARCHAR(30),
    dept_id    INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dept_id) REFERENCES department(dept_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS employee (
    employee_id        INT AUTO_INCREMENT PRIMARY KEY,
    full_name          VARCHAR(150) NOT NULL,
    email              VARCHAR(150) NOT NULL UNIQUE,
    phone              VARCHAR(30),
    job_title          VARCHAR(100),
    password           VARCHAR(255) NOT NULL,
    role               ENUM('admin','manager','employee') DEFAULT 'employee',
    dept_id            INT,
    manager_id         INT,
    avatar             VARCHAR(300) NULL DEFAULT NULL,
    deleted_at         TIMESTAMP    NULL DEFAULT NULL,
    two_factor_enabled TINYINT(1)   DEFAULT 1,
    created_at         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dept_id)    REFERENCES department(dept_id) ON DELETE SET NULL,
    FOREIGN KEY (manager_id) REFERENCES manager(manager_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS project (
    project_id   INT AUTO_INCREMENT PRIMARY KEY,
    project_name VARCHAR(200) NOT NULL,
    description  TEXT,
    budget       DECIMAL(15,2) DEFAULT 0,
    start_date   DATE,
    end_date     DATE,
    status       ENUM('planning','active','on_hold','completed','cancelled') DEFAULT 'planning',
    client_id    INT,
    deleted_at   TIMESTAMP NULL DEFAULT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES client(client_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS project_employee (
    project_id  INT NOT NULL,
    employee_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, employee_id),
    FOREIGN KEY (project_id)  REFERENCES project(project_id)   ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS task (
    task_id     INT AUTO_INCREMENT PRIMARY KEY,
    task_name   VARCHAR(200) NOT NULL,
    description TEXT,
    deadline    DATE,
    status      ENUM('todo','in_progress','done') DEFAULT 'todo',
    priority    ENUM('low','medium','high','critical') DEFAULT 'medium',
    notes       TEXT,
    project_id  INT NOT NULL,
    assigned_to INT,
    deleted_at  TIMESTAMP NULL DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id)  REFERENCES project(project_id)   ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES employee(employee_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS admin_manages (
    admin_id    INT NOT NULL,
    employee_id INT NOT NULL,
    PRIMARY KEY (admin_id, employee_id),
    FOREIGN KEY (admin_id)    REFERENCES admin(admin_id)       ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

-- ============================================
-- MESSAGING & NOTIFICATIONS
-- ============================================

CREATE TABLE IF NOT EXISTS message (
    message_id  INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT,
    project_id  INT,
    subject     VARCHAR(200),
    body        TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    folder      ENUM('inbox','sent','important','trash') DEFAULT 'inbox',
    starred     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES employee(employee_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES employee(employee_id) ON DELETE SET NULL,
    FOREIGN KEY (project_id)  REFERENCES project(project_id)  ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notification (
    notif_id    INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    title       VARCHAR(200) NOT NULL,
    body        TEXT,
    type        ENUM('task','project','message','system') DEFAULT 'system',
    is_read     TINYINT(1) DEFAULT 0,
    link        VARCHAR(300),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

-- ============================================
-- TASKS EXTRAS
-- ============================================

CREATE TABLE IF NOT EXISTS task_comment (
    comment_id  INT AUTO_INCREMENT PRIMARY KEY,
    task_id     INT NOT NULL,
    employee_id INT NOT NULL,
    comment     TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id)     REFERENCES task(task_id)         ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS task_attachment (
    attach_id   INT AUTO_INCREMENT PRIMARY KEY,
    task_id     INT NOT NULL,
    employee_id INT NOT NULL,
    file_name   VARCHAR(255) NOT NULL,
    file_path   VARCHAR(500) NOT NULL,
    file_size   INT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id)     REFERENCES task(task_id)         ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS time_entry (
    entry_id     INT AUTO_INCREMENT PRIMARY KEY,
    task_id      INT NOT NULL,
    employee_id  INT NOT NULL,
    date_worked  DATE NOT NULL,
    duration     DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    description  TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id)     REFERENCES task(task_id)     ON DELETE CASCADE,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS attachment (
    attach_id   INT AUTO_INCREMENT PRIMARY KEY,
    entity_type ENUM('task','project') NOT NULL,
    entity_id   INT NOT NULL,
    employee_id INT NOT NULL,
    file_name   VARCHAR(255) NOT NULL,
    file_path   VARCHAR(500) NOT NULL,
    file_size   INT DEFAULT 0,
    file_type   VARCHAR(100),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS comment (
    comment_id  INT AUTO_INCREMENT PRIMARY KEY,
    entity_type ENUM('task','project') NOT NULL,
    entity_id   INT NOT NULL,
    employee_id INT NOT NULL,
    comment     TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

-- ============================================
-- ACTIVITY & SETTINGS
-- ============================================

CREATE TABLE IF NOT EXISTS activity_log (
    log_id      INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT,
    action      VARCHAR(300) NOT NULL,
    entity_type VARCHAR(50),
    entity_id   INT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS setting (
    setting_key   VARCHAR(100) PRIMARY KEY,
    setting_value TEXT,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- CHAT
-- ============================================

CREATE TABLE IF NOT EXISTS chat_message (
    chat_id     INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    message     TEXT NOT NULL,
    is_read     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES employee(employee_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS chat_online (
    employee_id INT PRIMARY KEY,
    last_seen   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

-- ============================================
-- WORKBOARD
-- ============================================

CREATE TABLE IF NOT EXISTS workboard_tasks (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    title       VARCHAR(255) NOT NULL,
    description TEXT NULL,
    priority    ENUM('low','medium','high') DEFAULT 'medium',
    status      ENUM('todo','doing','done') DEFAULT 'todo',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

-- ============================================
-- INTEGRATIONS & API KEYS
-- ============================================

CREATE TABLE IF NOT EXISTS integrations (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    service_name VARCHAR(50) NOT NULL,
    is_connected TINYINT(1) DEFAULT 0,
    connected_at DATETIME NULL DEFAULT NULL,
    UNIQUE KEY unique_user_service (user_id, service_name),
    FOREIGN KEY (user_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS api_keys (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    api_key    VARCHAR(64)  NOT NULL UNIQUE,
    label      VARCHAR(100) DEFAULT 'Default',
    is_active  TINYINT(1)   DEFAULT 1,
    last_used  DATETIME     NULL,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES employee(employee_id) ON DELETE CASCADE
);

-- ============================================
-- AUTH: OTP & PASSWORD RESET
-- ============================================

CREATE TABLE IF NOT EXISTS otp_codes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    user_type  ENUM('admin','employee') NOT NULL,
    otp_code   CHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    used       TINYINT(1) DEFAULT 0,
    used_at    DATETIME NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_otp_user    (user_id, user_type),
    INDEX idx_otp_code    (otp_code),
    INDEX idx_otp_expires (expires_at),
    INDEX idx_otp_used    (used)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used        TINYINT(1) DEFAULT 0,
    used_at     DATETIME NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employee(employee_id) ON DELETE CASCADE,
    INDEX idx_prt_token    (token_hash),
    INDEX idx_prt_expires  (expires_at),
    INDEX idx_prt_employee (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- HELP CENTER, SUPPORT & CONTENT
-- ============================================

CREATE TABLE IF NOT EXISTS help_articles (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(255) NOT NULL,
    content    TEXT         NOT NULL,
    category   VARCHAR(100) DEFAULT 'General',
    icon       VARCHAR(10)  DEFAULT '📄',
    sort_order INT          DEFAULT 0,
    is_active  TINYINT(1)   DEFAULT 1,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS faq (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    question   VARCHAR(255) NOT NULL,
    answer     TEXT         NOT NULL,
    category   VARCHAR(100) DEFAULT 'General',
    sort_order INT          DEFAULT 0,
    is_active  TINYINT(1)   DEFAULT 1,
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS support_requests (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NULL,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    subject    VARCHAR(200) DEFAULT '',
    message    TEXT         NOT NULL,
    status     ENUM('open','in_progress','resolved') DEFAULT 'open',
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES employee(employee_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS tutorials (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    description TEXT         NOT NULL,
    thumbnail   VARCHAR(500) NOT NULL,
    video_url   VARCHAR(300) NOT NULL,
    category    VARCHAR(80)  DEFAULT 'General',
    sort_order  INT          DEFAULT 0,
    is_active   TINYINT(1)   DEFAULT 1,
    created_at  DATETIME     DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS about_content (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    section    VARCHAR(50)  NOT NULL UNIQUE,
    title      VARCHAR(255) NOT NULL,
    content    TEXT         NOT NULL,
    icon       VARCHAR(10)  DEFAULT '📄',
    sort_order INT          DEFAULT 0,
    is_active  TINYINT(1)   DEFAULT 1,
    updated_at DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS docs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(255) NOT NULL,
    content      TEXT         NOT NULL,
    section_slug VARCHAR(100) NOT NULL UNIQUE,
    category     VARCHAR(80)  DEFAULT 'General',
    icon         VARCHAR(10)  DEFAULT '📄',
    sort_order   INT          DEFAULT 0,
    is_active    TINYINT(1)   DEFAULT 1,
    created_at   DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- INDEXES
-- ============================================

CREATE INDEX IF NOT EXISTS idx_task_status       ON task(status);
CREATE INDEX IF NOT EXISTS idx_task_deadline     ON task(deadline);
CREATE INDEX IF NOT EXISTS idx_task_deleted      ON task(deleted_at);
CREATE INDEX IF NOT EXISTS idx_task_project      ON task(project_id);
CREATE INDEX IF NOT EXISTS idx_task_assigned     ON task(assigned_to);
CREATE INDEX IF NOT EXISTS idx_task_created      ON task(created_at);
CREATE INDEX IF NOT EXISTS idx_task_status_dl    ON task(status, deadline);

CREATE INDEX IF NOT EXISTS idx_proj_status       ON project(status);
CREATE INDEX IF NOT EXISTS idx_proj_deleted      ON project(deleted_at);
CREATE INDEX IF NOT EXISTS idx_proj_created      ON project(created_at);
CREATE INDEX IF NOT EXISTS idx_proj_client       ON project(client_id);

CREATE INDEX IF NOT EXISTS idx_emp_email         ON employee(email);
CREATE INDEX IF NOT EXISTS idx_emp_dept          ON employee(dept_id);
CREATE INDEX IF NOT EXISTS idx_emp_manager       ON employee(manager_id);
CREATE INDEX IF NOT EXISTS idx_emp_role          ON employee(role);
CREATE INDEX IF NOT EXISTS idx_emp_deleted       ON employee(deleted_at);

CREATE INDEX IF NOT EXISTS idx_notif_emp_read    ON notification(employee_id, is_read);
CREATE INDEX IF NOT EXISTS idx_notif_created     ON notification(created_at);

CREATE INDEX IF NOT EXISTS idx_actlog_emp        ON activity_log(employee_id);
CREATE INDEX IF NOT EXISTS idx_actlog_entity     ON activity_log(entity_type);
CREATE INDEX IF NOT EXISTS idx_actlog_created    ON activity_log(created_at);

CREATE INDEX IF NOT EXISTS idx_msg_sender        ON message(sender_id);
CREATE INDEX IF NOT EXISTS idx_msg_receiver      ON message(receiver_id);
CREATE INDEX IF NOT EXISTS idx_msg_folder        ON message(folder);
CREATE INDEX IF NOT EXISTS idx_msg_read          ON message(is_read);
CREATE INDEX IF NOT EXISTS idx_msg_created       ON message(created_at);

CREATE INDEX IF NOT EXISTS idx_tcomment_task     ON task_comment(task_id);
CREATE INDEX IF NOT EXISTS idx_tcomment_emp      ON task_comment(employee_id);
CREATE INDEX IF NOT EXISTS idx_tcomment_created  ON task_comment(created_at);

CREATE INDEX IF NOT EXISTS idx_tattach_task      ON task_attachment(task_id);
CREATE INDEX IF NOT EXISTS idx_tattach_emp       ON task_attachment(employee_id);

CREATE INDEX IF NOT EXISTS idx_comment_entity    ON comment(entity_type);
CREATE INDEX IF NOT EXISTS idx_comment_id        ON comment(entity_id);
CREATE INDEX IF NOT EXISTS idx_comment_emp       ON comment(employee_id);
CREATE INDEX IF NOT EXISTS idx_comment_created   ON comment(created_at);

CREATE INDEX IF NOT EXISTS idx_attach_entity     ON attachment(entity_type);
CREATE INDEX IF NOT EXISTS idx_attach_id         ON attachment(entity_id);
CREATE INDEX IF NOT EXISTS idx_attach_emp        ON attachment(employee_id);

CREATE INDEX IF NOT EXISTS idx_chat_sender       ON chat_message(sender_id);
CREATE INDEX IF NOT EXISTS idx_chat_receiver     ON chat_message(receiver_id);
CREATE INDEX IF NOT EXISTS idx_chat_created      ON chat_message(created_at);

CREATE INDEX IF NOT EXISTS idx_wb_user           ON workboard_tasks(user_id);
CREATE INDEX IF NOT EXISTS idx_wb_status         ON workboard_tasks(status);

CREATE INDEX IF NOT EXISTS idx_api_key           ON api_keys(api_key);

CREATE INDEX IF NOT EXISTS idx_help_category     ON help_articles(category);
CREATE INDEX IF NOT EXISTS idx_faq_category      ON faq(category);
CREATE INDEX IF NOT EXISTS idx_support_email     ON support_requests(email);
CREATE INDEX IF NOT EXISTS idx_support_status    ON support_requests(status);

CREATE INDEX IF NOT EXISTS idx_docs_slug         ON docs(section_slug);
CREATE INDEX IF NOT EXISTS idx_docs_category     ON docs(category);
CREATE INDEX IF NOT EXISTS idx_docs_active       ON docs(is_active);

CREATE INDEX IF NOT EXISTS idx_client_name       ON client(client_name);
CREATE INDEX IF NOT EXISTS idx_dept_name         ON department(dept_name);
CREATE INDEX IF NOT EXISTS idx_manager_email     ON manager(email);

-- ============================================
-- SEED DATA  (default password = "password")
-- ============================================

INSERT IGNORE INTO admin (username, password) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT IGNORE INTO department (dept_id, dept_name, location) VALUES
(1, 'Engineering', 'Floor 2'),
(2, 'Design',      'Floor 3');

INSERT IGNORE INTO manager (manager_id, name, email, phone, dept_id) VALUES
(1, 'Alice Johnson', 'alice@pms.com', '0501111111', 1),
(2, 'Bob Williams',  'bob@pms.com',   '0502222222', 2);

INSERT IGNORE INTO employee (employee_id, full_name, email, phone, job_title, password, role, dept_id, manager_id) VALUES
(1, 'John Smith', 'john@pms.com', '0503333333', 'Backend Developer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 1, 1),
(2, 'Sara Lee',   'sara@pms.com', '0504444444', 'UI Designer',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 2, 2),
(3, 'Mike Brown', 'mike@pms.com', '0505555555', 'Project Manager',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager',  1, 1);

INSERT IGNORE INTO client (client_id, client_name, contact_person, email, phone, address) VALUES
(1, 'TechCorp Ltd',  'David Green', 'david@techcorp.com', '0506666666', '123 Tech Street'),
(2, 'DesignHub Inc', 'Emma White',  'emma@designhub.com', '0507777777', '456 Design Ave');

INSERT IGNORE INTO project (project_id, project_name, description, budget, start_date, end_date, status, client_id) VALUES
(1, 'Website Redesign', 'Redesign the company website',       15000.00, '2025-01-01', '2025-06-30', 'active',    1),
(2, 'Mobile App',       'Build a cross-platform mobile app',  30000.00, '2025-02-01', '2025-12-31', 'planning',  2),
(3, 'CRM System',       'Customer relationship management',   20000.00, '2024-11-01', '2025-03-31', 'completed', 1);

INSERT IGNORE INTO project_employee (project_id, employee_id) VALUES
(1, 1), (1, 2), (2, 1), (2, 3), (3, 2), (3, 3);

INSERT IGNORE INTO task (task_id, task_name, description, deadline, status, project_id, assigned_to) VALUES
(1, 'Design Homepage',      'Create mockups for homepage',   '2025-02-15', 'done',        1, 2),
(2, 'Build Login API',      'REST API for authentication',   '2025-03-01', 'in_progress', 1, 1),
(3, 'Setup Database',       'Design and create DB schema',   '2025-02-28', 'done',        1, 1),
(4, 'App Wireframes',       'Wireframes for mobile screens', '2025-04-01', 'todo',        2, 2),
(5, 'Backend Architecture', 'Plan the backend structure',    '2025-05-01', 'todo',        2, 3);

INSERT IGNORE INTO setting (setting_key, setting_value) VALUES
('company_name',  'My Company'),
('company_email', 'admin@company.com'),
('timezone',      'Asia/Riyadh'),
('date_format',   'Y-m-d');

INSERT IGNORE INTO message (sender_id, receiver_id, project_id, subject, body) VALUES
(1, 2, 1, 'Homepage design feedback', 'Hi Sara, the homepage mockup looks great! Can you add a dark mode version?'),
(2, 1, 1, 'Re: Homepage design feedback', 'Sure John, I will have it ready by Friday.'),
(3, 1, 2, 'Mobile App kickoff', 'Team, we start the mobile app sprint next Monday. Please review the wireframes.');

INSERT IGNORE INTO notification (employee_id, title, body, type, link) VALUES
(1, 'New task assigned', 'You have been assigned: Build Login API', 'task', '/pms/pages/tasks.php'),
(2, 'Task overdue', 'App Wireframes is past its deadline', 'task', '/pms/pages/tasks.php'),
(3, 'Project updated', 'Website Redesign status changed to Active', 'project', '/pms/pages/projects.php');

INSERT IGNORE INTO task_comment (task_id, employee_id, comment) VALUES
(1, 2, 'Mockup completed and uploaded to Figma.'),
(2, 1, 'Working on JWT authentication, 60% done.'),
(2, 3, 'Please make sure to add refresh token support.');

INSERT IGNORE INTO api_keys (user_id, api_key, label)
VALUES (1, 'pms_demo_key_abc123xyz', 'Demo Key');


INSERT IGNORE INTO help_articles (title, content, category, icon, sort_order) VALUES
('Getting Started',    'Learn how to create your account, log in, and set up your first project in ProManage. Start by registering at the sign-up page, then explore the Dashboard to get an overview of your workspace.', 'Basics',    '🚀', 1),
('Task Management',    'Create, assign, and track tasks with priorities and deadlines. Use the Work Board for a visual drag-and-drop experience, or the Tasks list for a detailed table view.',                           'Features',  '✅', 2),
('Team Collaboration', 'Invite team members, assign them to projects, and communicate using the built-in Live Chat. Manage departments and roles from the Team section.',                                                'Features',  '👥', 3),
('Account Settings',   'Update your profile picture, change your password, and manage notification preferences from the Profile and Settings pages.',                                                                   'Account',   '⚙️', 4),
('Projects & Clients', 'Create projects with budgets and timelines, assign them to clients, and track progress automatically based on task completion.',                                                                'Features',  '📁', 5),
('Integrations',       'Connect ProManage with Slack, GitHub, Google Drive, Zoom, and more from the Integrations page. Toggle connections on or off instantly.',                                                       'Advanced',  '🔗', 6),
('Reports & Analytics','View project health, task completion rates, and team performance from the Analytics and Reports pages. Export data as needed.',                                                                 'Advanced',  '📊', 7),
('Billing & Plans',    'ProManage is free for all basic features. Premium plans with advanced analytics and unlimited storage are available for growing teams.',                                                        'Account',   '💳', 8);

INSERT IGNORE INTO faq (id, question, answer, category, sort_order) VALUES
(1, 'How do I create a project?',    'Go to the Dashboard and click "New Project". Fill in the project name, description, budget, start/end dates, and assign a client. Click Save to create it.',                    'Projects',      1),
(2, 'Can I invite team members?',    'Team members register themselves via the Sign Up page. Once registered, an admin can assign them to departments and projects from the Team Members section.',                    'Team',          2),
(3, 'Is ProManage free to use?',     'Yes! All core features including projects, tasks, team management, live chat, and the work board are completely free to use.',                                                   'Billing',       3),
(4, 'How do I reset my password?',   'Click "Forgot Password" on the Login page. Enter your registered email and follow the instructions to set a new password.',                                                     'Account',       4),
(5, 'How do I track task progress?', 'Use the Work Board for a visual drag-and-drop view, or the Tasks list for a detailed table. The Dashboard shows a live summary of all task statuses.',                          'Tasks',         5),
(6, 'Can I export my data?',         'Yes. Go to the Export page in the navigation menu to download tasks and projects as CSV files.',                                                                                 'Features',      6),
(7, 'How do I use the Live Chat?',   'Click "Chat" in the navigation bar. Select a team member from the left panel to start a real-time conversation.',                                                               'Communication', 7),
(8, 'How do I connect integrations?','Go to the Integrations page and toggle any service on or off. Connections are saved instantly to your account.',                                                                'Integrations',  8);

INSERT IGNORE INTO tutorials (title, description, thumbnail, video_url, category, sort_order) VALUES
('Getting Started',      'Learn how to create your first project and set up your account in PMS.',          'https://images.unsplash.com/photo-1521737604893-d14cc237f11d?w=600&q=80', 'https://www.youtube.com/embed/1rs2OD3jH5g', 'Basics',        1),
('Task Management',      'Understand how to create, assign, and track tasks efficiently.',                  'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600&q=80', 'https://www.youtube.com/embed/ZK-rNEhJIDs', 'Tasks',         2),
('Team Collaboration',   'Learn how to collaborate with your team in real time.',                           'https://images.unsplash.com/photo-1551836022-d5d88e9218df?w=600&q=80', 'https://www.youtube.com/embed/7V2h0R8L2Uw', 'Team',          3),
('Analytics Dashboard',  'Understand project insights and performance tracking tools.',                     'https://images.unsplash.com/photo-1556741533-f6acd647d2fb?w=600&q=80', 'https://www.youtube.com/embed/9No-FiEInLA', 'Reports',       4),
('Work Board (Kanban)',  'Master drag-and-drop task management with the visual Work Board.',                'https://images.unsplash.com/photo-1611224923853-80b023f02d71?w=600&q=80', 'https://www.youtube.com/embed/2JYT5f2isg4', 'Tasks',         5),
('Live Chat & Messaging','Communicate with your team instantly using the built-in live chat.',              'https://images.unsplash.com/photo-1611746872915-64382b5c76da?w=600&q=80', 'https://www.youtube.com/embed/2JYT5f2isg4', 'Communication', 6);

INSERT IGNORE INTO about_content (section, title, content, icon, sort_order) VALUES
('intro_heading',  'Who We Are',    'ProManage is a modern project management system designed to help teams collaborate efficiently, manage tasks seamlessly, and deliver projects on time — all from one unified platform.',                                                                                                    '🏢', 0),
('mission',        'Our Mission',   'To simplify workflows and empower teams of every size to achieve more with less friction. We believe great tools should get out of the way and let people do their best work.',                                                                                                           '🎯', 1),
('vision',         'Our Vision',    'To become the most trusted project management platform for modern teams worldwide — where every project is delivered on time, every team member is aligned, and every goal is achieved.',                                                                                                 '🚀', 2),
('values',         'Our Values',    'We are built on collaboration, continuous innovation, and radical transparency. We treat every user as a partner and every piece of feedback as an opportunity to grow.',                                                                                                                 '🤝', 3),
('learn_more',     'Why ProManage?','ProManage combines task tracking, team collaboration, live chat, analytics, and integrations into one seamless experience. No switching between tools — everything your team needs is right here.',                                                                                       '💡', 4),
('stats_projects', '500+',          'Projects Managed',  '📁', 5),
('stats_tasks',    '12,000+',       'Tasks Completed',   '✅', 6),
('stats_teams',    '300+',          'Teams Onboarded',   '👥', 7),
('stats_uptime',   '99.9%',         'Platform Uptime',   '⚡', 8);


INSERT IGNORE INTO docs (title, content, section_slug, category, icon, sort_order) VALUES

('Introduction',
'<p>The <strong>ProManage Project Management System (PMS)</strong> helps teams manage tasks, projects, and collaboration in one unified platform.</p><p>Whether you are a small startup or a large enterprise, PMS gives you the tools to plan, execute, and track every aspect of your projects with clarity and confidence.</p><h4>Key Highlights</h4><ul><li>📁 <strong>Project Management</strong> — Create and organize projects with budgets, timelines, and client assignments.</li><li>✅ <strong>Task Tracking</strong> — Assign tasks, set priorities, and monitor progress in real time.</li><li>📋 <strong>Work Board</strong> — Visualize workflow with a drag-and-drop Kanban-style board.</li><li>💬 <strong>Live Chat</strong> — Communicate instantly with your team without leaving the app.</li><li>📊 <strong>Analytics</strong> — Get insights into project health and team performance.</li></ul>',
'intro', 'Getting Started', '🚀', 1),

('Setup Guide',
'<p>Getting started with PMS takes less than 5 minutes.</p><h4>Step 1 — Create an Account</h4><p>Visit the registration page and fill in your name, email, and password.</p><h4>Step 2 — Log In</h4><p>Use your email and password to sign in. Admins log in with their username instead of email.</p><h4>Step 3 — Explore the Dashboard</h4><p>After login you will land on the Dashboard, which shows live stats for projects, tasks, and team activity.</p>',
'setup', 'Getting Started', '⚙️', 2),

('Task Management',
'<p>Tasks are the core unit of work in PMS. Every task belongs to a project and can be assigned to a team member.</p><h4>Task Fields</h4><ul><li><strong>Task Name</strong> — A short, descriptive title.</li><li><strong>Project</strong> — The project this task belongs to.</li><li><strong>Assigned To</strong> — The team member responsible.</li><li><strong>Priority</strong> — Low, Medium, High, or Critical.</li><li><strong>Deadline</strong> — The due date for completion.</li><li><strong>Status</strong> — To Do, In Progress, or Done.</li></ul>',
'tasks', 'Features', '✅', 3),

('Projects',
'<p>Projects group related tasks together and are assigned to clients with budgets and timelines.</p><h4>Project Statuses</h4><ul><li>planning — Not yet started</li><li>active — Currently in progress</li><li>on_hold — Temporarily paused</li><li>completed — Successfully finished</li><li>cancelled — Discontinued</li></ul>',
'projects', 'Features', '📁', 4),

('Team & Departments',
'<p>PMS supports a full organizational structure with departments, managers, and employees.</p><h4>Roles</h4><ul><li><strong>Admin</strong> — Full access to all features, settings, and user management.</li><li><strong>Manager</strong> — Can manage projects and tasks within their department.</li><li><strong>Employee</strong> — Can view and update tasks assigned to them.</li></ul>',
'team', 'Features', '👥', 5),

('Live Chat',
'<p>The built-in Live Chat lets team members communicate in real time without leaving PMS.</p><h4>Features</h4><ul><li>1-on-1 conversations with any team member</li><li>Online/offline status indicators</li><li>Unread message badges in the navbar</li><li>Enter to send, Shift+Enter for new line</li></ul>',
'chat', 'Features', '💬', 6),

('API Usage',
'<p>PMS exposes a set of internal REST-style API endpoints used by the frontend.</p><h4>Available Endpoints</h4><ul><li>GET /pms/api/tasks.php — List tasks</li><li>GET /pms/api/team.php — List team members</li><li>GET /pms/api/analytics.php — Dashboard stats</li><li>GET /pms/api/search.php?q=... — Global search</li><li>POST /pms/api/update_task_status.php — Update task status</li></ul>',
'api', 'Developer', '🔌', 7),

('Security',
'<p>PMS is built with security best practices throughout.</p><ul><li>Passwords hashed with <code>password_hash()</code> using BCRYPT.</li><li>Session-based authentication.</li><li>All queries use PDO prepared statements.</li><li>All output escaped with <code>htmlspecialchars()</code>.</li></ul>',
'security', 'Developer', '🔒', 8),

('FAQ',
'<p>Answers to the most common questions about ProManage PMS.</p><h4>Is PMS free to use?</h4><p>Yes. The entire system is open source and free for personal and commercial use.</p><h4>What are the server requirements?</h4><p>PHP 7.4+, MySQL 5.7+, Apache or Nginx.</p>',
'faq', 'Support', '❓', 9);
