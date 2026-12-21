/* StudyFlow API client. Access tokens are kept in sessionStorage and attached to every protected request. */
(() => {
  const API_BASE = window.STUDYFLOW_API_BASE || '/api/v1';
  const TOKEN_KEY = 'studyflow_access_token';
  const USER_KEY = 'studyflow_user';
  const token = () => sessionStorage.getItem(TOKEN_KEY);
  const saveSession = data => { sessionStorage.setItem(TOKEN_KEY, data.token); sessionStorage.setItem(USER_KEY, JSON.stringify(data.user)); };
  const clearSession = () => { sessionStorage.removeItem(TOKEN_KEY); sessionStorage.removeItem(USER_KEY); };
  async function request(path, options = {}) {
    const headers = { Accept: 'application/json', ...(options.body ? { 'Content-Type': 'application/json' } : {}), ...(token() ? { Authorization: `Bearer ${token()}` } : {}), ...(options.headers || {}) };
    const response = await fetch(`${API_BASE}${path}`, { ...options, headers, body: options.body ? JSON.stringify(options.body) : undefined });
    const payload = await response.json().catch(() => ({}));
    if (!response.ok) {
      if (response.status === 401 && path !== '/auth/login' && path !== '/auth/register') { clearSession(); window.location.hash = '#login'; }
      const error = new Error(payload.message || `Request failed (${response.status}).`); error.status = response.status; error.payload = payload; throw error;
    }
    return payload;
  }
  const normalize = {
    courses: r => ({ id: +r.course_id, name: r.course_name, code: r.course_code, instructor: r.instructor || '', semester: r.semester || '', progress: +r.progress, color: 'blue' }),
    assignments: (r, cats) => ({ id: +r.assignment_id, title: r.title, courseId: +r.course_id, due: r.due_date || '', priority: r.priority[0].toUpperCase() + r.priority.slice(1), status: ({ in_progress: 'In progress', pending: 'Pending', completed: 'Completed' })[r.status] || r.status, category: cats.find(c => c.id === +r.category_id)?.name || 'Uncategorized', categoryId: r.category_id ? +r.category_id : null, description: r.description || '' }),
    sessions: r => { const start = String(r.start_at || '').replace(' ', 'T'); const end = String(r.end_at || '').replace(' ', 'T'); return { id: +r.session_id, title: r.title, courseId: r.course_id ? +r.course_id : null, date: start.slice(0, 10), start: start.slice(11, 16), end: end.slice(11, 16), duration: +r.duration_minutes }; },
    notes: (r, cats) => ({ id: +r.note_id, title: r.title, body: r.body, courseId: r.course_id ? +r.course_id : null, categoryId: r.category_id ? +r.category_id : null, category: cats.find(c => c.id === +r.category_id)?.name || 'Uncategorized', updated: r.updated_at || r.created_at || '' }),
    categories: r => ({ id: +r.category_id, name: r.name, color: r.color })
  };
  function payloadFor(kind, item) {
    if (kind === 'course') return { course_name: item.name, course_code: item.code, instructor: item.instructor || null, semester: item.semester || null, progress: Number(item.progress || 0) };
    if (kind === 'assignment') return { title: item.title, course_id: Number(item.courseId), category_id: item.categoryId ? Number(item.categoryId) : null, description: item.description || null, due_date: item.due || null, priority: item.priority.toLowerCase(), status: ({ 'In progress': 'in_progress', Pending: 'pending', Completed: 'completed' })[item.status] || 'pending' };
    if (kind === 'session') return { title: item.title, course_id: item.courseId ? Number(item.courseId) : null, start_at: `${item.date} ${item.start}:00`, end_at: `${item.date} ${item.end}:00`, duration_minutes: Number(item.duration) };
    if (kind === 'note') return { title: item.title, body: item.body, course_id: item.courseId ? Number(item.courseId) : null, category_id: item.categoryId ? Number(item.categoryId) : null };
    if (kind === 'category') return { name: item.name, color: item.color };
    throw new Error('Unsupported resource type.');
  }
  async function loadWorkspace() {
    const categories = (await request('/categories')).data.map(normalize.categories);
    const [courses, assignments, sessions, notes] = await Promise.all(['courses', 'assignments', 'study-sessions', 'notes'].map(p => request(`/${p}`)));
    const workspace = { categories, courses: courses.data.map(normalize.courses), assignments: assignments.data.map(r => normalize.assignments(r, categories)), sessions: sessions.data.map(normalize.sessions), notes: notes.data.map(r => normalize.notes(r, categories)), users: [] };
    if (StudyFlowAPI.user()?.role === 'admin') workspace.users = (await request('/users')).data;
    return workspace;
  }
  window.StudyFlowAPI = {
    token, user: () => { try { return JSON.parse(sessionStorage.getItem(USER_KEY) || 'null'); } catch { return null; } },
    request, saveSession, clearSession, loadWorkspace,
    async login(email, password) { const r = await request('/auth/login', { method: 'POST', body: { email, password } }); saveSession(r.data); return r.data.user; },
    async register(full_name, email, password) { const r = await request('/auth/register', { method: 'POST', body: { full_name, email, password } }); saveSession(r.data); return r.data.user; },
    async me() { const r = await request('/auth/me'); sessionStorage.setItem(USER_KEY, JSON.stringify(r.data)); return r.data; },
    async logout() { try { await request('/auth/logout', { method: 'POST', body: {} }); } finally { clearSession(); } },
    async save(kind, item, id) { const path = ({ course: 'courses', assignment: 'assignments', session: 'sessions', note: 'notes', category: 'categories' })[kind]; const method = id ? 'PATCH' : 'POST'; return request(`/${path}${id ? `/${id}` : ''}`, { method, body: payloadFor(kind, item) }); },
    async remove(kind, id) { const path = ({ course: 'courses', assignment: 'assignments', session: 'sessions', note: 'notes', category: 'categories' })[kind]; return request(`/${path}/${id}`, { method: 'DELETE' }); },
    async updateProfile(data) { return request('/auth/profile', { method: 'PATCH', body: data }); },
    async searchBooks(q) { return request(`/resources/search?q=${encodeURIComponent(q)}&limit=8`); }
  };
})();
