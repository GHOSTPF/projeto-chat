import axios from 'axios';

const api = axios.create({
  baseURL: process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

// Attach bearer token from localStorage on every request
api.interceptors.request.use((config) => {
  if (typeof window !== 'undefined') {
    const token = localStorage.getItem('auth_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
  }
  return config;
});

// Handle 401 globally — redirect to login
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && typeof window !== 'undefined') {
      localStorage.removeItem('auth_token');
      window.location.href = '/auth/login';
    }
    return Promise.reject(error);
  }
);

export default api;

// ─── Auth ─────────────────────────────────────────────────────────────────────
export const authApi = {
  register: (data: object) => api.post('/auth/register', data),
  login: (data: object) => api.post('/auth/login', data),
  logout: () => api.post('/auth/logout'),
  me: () => api.get('/auth/me'),
  enable2fa: () => api.post('/auth/2fa/enable'),
  confirm2fa: (otp: string) => api.post('/auth/2fa/confirm', { otp }),
  verify2fa: (otp: string) => api.post('/auth/2fa/verify', { otp }),
  disable2fa: (otp: string) => api.post('/auth/2fa/disable', { otp }),
};

// ─── Users ────────────────────────────────────────────────────────────────────
export const usersApi = {
  list: (q?: string) => api.get('/users', { params: { q } }),
  search: (q: string) => api.get('/users/search', { params: { q } }),
  get: (id: number) => api.get(`/users/${id}`),
  update: (data: object) => api.put('/users/me', data),
  uploadAvatar: (formData: FormData) =>
    api.post('/users/me/avatar', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    }),
  changePassword: (data: object) => api.put('/users/me/password', data),
  delete: (password: string) => api.delete('/users/me', { data: { password } }),
};

// ─── Conversations ────────────────────────────────────────────────────────────
export const conversationsApi = {
  list: (page = 1) => api.get('/conversations', { params: { page } }),
  create: (data: object) => api.post('/conversations', data),
  get: (id: number) => api.get(`/conversations/${id}`),
  update: (id: number, data: object) => api.put(`/conversations/${id}`, data),
  leave: (id: number) => api.delete(`/conversations/${id}/leave`),
};

// ─── Messages ─────────────────────────────────────────────────────────────────
export const messagesApi = {
  list: (convId: number, page = 1) =>
    api.get(`/conversations/${convId}/messages`, { params: { page } }),
  send: (convId: number, data: object) =>
    api.post(`/conversations/${convId}/messages`, data),
  update: (convId: number, msgId: number, content: string) =>
    api.put(`/conversations/${convId}/messages/${msgId}`, { content }),
  delete: (convId: number, msgId: number) =>
    api.delete(`/conversations/${convId}/messages/${msgId}`),
  typing: (convId: number) => api.post(`/conversations/${convId}/typing`),
  search: (convId: number, q: string) =>
    api.get(`/conversations/${convId}/messages/search`, { params: { q } }),
};
