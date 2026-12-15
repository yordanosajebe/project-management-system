// =============================================
//  api.js — Central API helper
//  All fetch calls go through here
// =============================================

const API_BASE = '/project-management-system/pms/api';

/**
 * Generic request wrapper
 * Returns parsed JSON or throws an error message string
 */
async function apiRequest(endpoint, method = 'GET', body = null) {
    const options = {
        method,
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include'   // send session cookie
    };

    if (body && method !== 'GET') {
        options.body = JSON.stringify(body);
    }

    const res = await fetch(`${API_BASE}/${endpoint}`, options);
    const data = await res.json();

    if (!data.success) {
        throw new Error(data.message || 'Something went wrong');
    }

    return data;
}

// ── Auth ─────────────────────────────────────
// Note: Auth uses PHP pages directly, not REST API
const Auth = {
    login:    (email, password, role = 'employee') => {
        // Auth is handled by PHP pages, not API
        // This is a placeholder for compatibility
        return Promise.reject(new Error('Use PHP login page directly'));
    },

    register: (payload) => {
        return Promise.reject(new Error('Use PHP register page directly'));
    },

    logout:   () => {
        return Promise.reject(new Error('Use PHP logout page directly'));
    },
};

// ── Projects ─────────────────────────────────
const Projects = {
    getAll:   ()       => apiRequest('v1/projects.php'),
    getOne:   (id)     => apiRequest(`v1/projects.php?id=${id}`),
    create:   (data)   => apiRequest('v1/projects.php', 'POST', data),
    update:   (id, d)  => apiRequest(`v1/projects.php/${id}`, 'PUT', d),
    remove:   (id)     => apiRequest(`v1/projects.php/${id}`, 'DELETE'),

    // Team assignment - needs to be implemented
    getTeam:  (projectId)              => apiRequest(`team.php?project_id=${projectId}`),
    assign:   (projectId, employeeIds) => apiRequest('team.php', 'POST', { project_id: projectId, employee_ids: employeeIds }),
    unassign: (projectId, employeeId)  => apiRequest(`team.php?project_id=${projectId}&employee_id=${employeeId}`, 'DELETE'),
};

// ── Tasks ─────────────────────────────────────
const Tasks = {
    getAll:       ()          => apiRequest('v1/tasks.php'),
    getByProject: (projectId) => apiRequest(`v1/tasks.php?project_id=${projectId}`),
    getOne:       (id)        => apiRequest(`v1/tasks.php?id=${id}`),
    create:       (data)      => apiRequest('v1/tasks.php', 'POST', data),
    update:       (id, data)  => apiRequest(`v1/tasks.php/${id}`, 'PUT', data),
    updateStatus: (id, status) => apiRequest(`v1/tasks.php/${id}`, 'PUT', { status }),
    remove:       (id)        => apiRequest(`v1/tasks.php/${id}`, 'DELETE'),
};

// ── Employees ────────────────────────────────
const Employees = {
    getAll:  ()       => apiRequest('v1/users.php?role=employee'),
    getOne:  (id)     => apiRequest(`v1/users.php?id=${id}`),
    create:  (data)   => apiRequest('v1/users.php', 'POST', { ...data, role: 'employee' }),
    update:  (id, d)  => apiRequest(`v1/users.php/${id}`, 'PUT', d),
    remove:  (id)     => apiRequest(`v1/users.php/${id}`, 'DELETE'),
};

// ── Clients ──────────────────────────────────
// Note: Clients API needs to be created
const Clients = {
    getAll:  ()       => Promise.reject(new Error('Clients API not implemented')),
    getOne:  (id)     => Promise.reject(new Error('Clients API not implemented')),
    create:  (data)   => Promise.reject(new Error('Clients API not implemented')),
    update:  (id, d)  => Promise.reject(new Error('Clients API not implemented')),
    remove:  (id)     => Promise.reject(new Error('Clients API not implemented')),
};

// ── Departments ──────────────────────────────
// Note: Departments API needs to be created
const Departments = {
    getAll:  ()       => Promise.reject(new Error('Departments API not implemented')),
    getOne:  (id)     => Promise.reject(new Error('Departments API not implemented')),
    create:  (data)   => Promise.reject(new Error('Departments API not implemented')),
    update:  (id, d)  => Promise.reject(new Error('Departments API not implemented')),
    remove:  (id)     => Promise.reject(new Error('Departments API not implemented')),
};

// ── Managers ─────────────────────────────────
// Note: Managers are users with role='manager'
const Managers = {
    getAll:  ()       => apiRequest('v1/users.php?role=manager'),
    getOne:  (id)     => apiRequest(`v1/users.php?id=${id}`),
    create:  (data)   => apiRequest('v1/users.php', 'POST', { ...data, role: 'manager' }),
    update:  (id, d)  => apiRequest(`v1/users.php/${id}`, 'PUT', d),
    remove:  (id)     => apiRequest(`v1/users.php/${id}`, 'DELETE'),
};

// ── Dashboard ────────────────────────────────
const Dashboard = {
    getStats: () => apiRequest('analytics.php'),
};

// ── Session helpers ──────────────────────────
const Session = {
    save: (user) => {
        localStorage.setItem('pms_user', JSON.stringify(user));
    },
    get: () => {
        try { return JSON.parse(localStorage.getItem('pms_user')); }
        catch { return null; }
    },
    clear: () => localStorage.removeItem('pms_user'),
    isLoggedIn: () => !!localStorage.getItem('pms_user'),
};
