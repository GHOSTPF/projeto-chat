import { create } from 'zustand';
import { Conversation, Message, PaginatedResponse, TypingEvent } from '@/types';
import { conversationsApi, messagesApi } from '@/lib/api';

interface ChatState {
  conversations: Conversation[];
  activeConversationId: number | null;
  messages: Record<number, Message[]>;
  typingUsers: Record<number, TypingEvent[]>;
  isLoadingConversations: boolean;
  isLoadingMessages: boolean;

  // Actions
  loadConversations: () => Promise<void>;
  setActiveConversation: (id: number) => void;
  loadMessages: (convId: number, page?: number) => Promise<void>;
  addMessage: (message: Message) => void;
  updateMessage: (message: Message) => void;
  removeMessage: (convId: number, msgId: number) => void;
  setTyping: (convId: number, event: TypingEvent) => void;
  clearTyping: (convId: number, userId: number) => void;
  updateConversationLastMessage: (message: Message) => void;
}

export const useChatStore = create<ChatState>((set, get) => ({
  conversations: [],
  activeConversationId: null,
  messages: {},
  typingUsers: {},
  isLoadingConversations: false,
  isLoadingMessages: false,

  loadConversations: async () => {
    set({ isLoadingConversations: true });
    try {
      const { data } = await conversationsApi.list();
      set({ conversations: data.data });
    } finally {
      set({ isLoadingConversations: false });
    }
  },

  setActiveConversation: (id) => {
    set({ activeConversationId: id });
  },

  loadMessages: async (convId, page = 1) => {
    set({ isLoadingMessages: true });
    try {
      const { data } = await messagesApi.list(convId, page);
      const existing = get().messages[convId] ?? [];
      const newMessages: Message[] = data.data.reverse();

      set({
        messages: {
          ...get().messages,
          // Prepend older messages when paginating (page > 1)
          [convId]: page > 1 ? [...newMessages, ...existing] : newMessages,
        },
      });
    } finally {
      set({ isLoadingMessages: false });
    }
  },

  addMessage: (message) => {
    const { messages } = get();
    const convMessages = messages[message.conversation_id] ?? [];
    set({
      messages: {
        ...messages,
        [message.conversation_id]: [...convMessages, message],
      },
    });
    get().updateConversationLastMessage(message);
  },

  updateMessage: (message) => {
    const { messages } = get();
    const convMessages = messages[message.conversation_id] ?? [];
    set({
      messages: {
        ...messages,
        [message.conversation_id]: convMessages.map((m) =>
          m.id === message.id ? message : m
        ),
      },
    });
  },

  removeMessage: (convId, msgId) => {
    const { messages } = get();
    set({
      messages: {
        ...messages,
        [convId]: (messages[convId] ?? []).filter((m) => m.id !== msgId),
      },
    });
  },

  setTyping: (convId, event) => {
    const { typingUsers } = get();
    const current = (typingUsers[convId] ?? []).filter(
      (u) => u.user_id !== event.user_id
    );
    set({ typingUsers: { ...typingUsers, [convId]: [...current, event] } });

    // Auto-remove typing after 3 seconds
    setTimeout(() => {
      get().clearTyping(convId, event.user_id);
    }, 3000);
  },

  clearTyping: (convId, userId) => {
    const { typingUsers } = get();
    set({
      typingUsers: {
        ...typingUsers,
        [convId]: (typingUsers[convId] ?? []).filter((u) => u.user_id !== userId),
      },
    });
  },

  updateConversationLastMessage: (message) => {
    set((state) => ({
      conversations: state.conversations
        .map((c) =>
          c.id === message.conversation_id
            ? { ...c, latest_message: message, updated_at: message.created_at }
            : c
        )
        .sort(
          (a, b) =>
            new Date(b.updated_at).getTime() - new Date(a.updated_at).getTime()
        ),
    }));
  },
}));
