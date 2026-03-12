// ─── User ────────────────────────────────────────────────────────────────────
export interface User {
  id: number;
  name: string;
  email: string;
  avatar: string | null;
  bio: string | null;
  is_online: boolean;
  last_seen_at: string | null;
  two_factor_enabled: boolean;
  locale: string;
  created_at: string;
}

// ─── Auth ─────────────────────────────────────────────────────────────────────
export interface AuthResponse {
  message: string;
  user: User;
  token: string;
}

export interface LoginPayload {
  email: string;
  password: string;
}

export interface RegisterPayload {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
}

// ─── Conversation ─────────────────────────────────────────────────────────────
export type ConversationType = 'direct' | 'group';

export interface Conversation {
  id: number;
  name: string | null;
  type: ConversationType;
  avatar: string | null;
  description: string | null;
  participants: User[];
  latest_message: Message | null;
  unread_count: number;
  created_at: string;
  updated_at: string;
}

// ─── Message ──────────────────────────────────────────────────────────────────
export type MessageType = 'text' | 'image' => 'file' | 'system';

export interface Message {
  id: number;
  content: string;
  type: MessageType;
  metadata: Record<string, unknown> | null;
  is_edited: boolean;
  parent_id: number | null;
  parent: Message | null;
  conversation_id: number;
  user: User;
  created_at: string;
  updated_at: string;
}

// ─── Pagination ───────────────────────────────────────────────────────────────
export interface PaginatedResponse<T> {
  data: T[];
  links: {
    first: string;
    last: string;
    prev: string | null;
    next: string | null;
  };
  meta: {
    current_page: number;
    from: number;
    last_page: number;
    per_page: number;
    to: number;
    total: number;
  };
}

// ─── WebSocket ────────────────────────────────────────────────────────────────
export interface TypingEvent {
  user_id: number;
  user_name: string;
}
