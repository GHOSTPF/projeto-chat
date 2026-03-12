'use client';

import { useEffect } from 'react';
import { ConversationList } from '@/components/chat/ConversationList';
import { ChatWindow } from '@/components/chat/ChatWindow';
import { useChatStore } from '@/store/chatStore';
import { useAuthStore } from '@/store/authStore';
import { getEcho } from '@/lib/echo';
import { Message } from '@/types';

export default function ChatPage() {
  const { loadConversations, activeConversationId, addMessage, setTyping } = useChatStore();
  const { user } = useAuthStore();

  useEffect(() => {
    loadConversations();
  }, [loadConversations]);

  // Subscribe to all user's conversations via Echo
  useEffect(() => {
    if (!user) return;
    const echo = getEcho();

    // Private user channel for real-time notifications
    echo.private(`App.Models.User.${user.id}`)
      .notification((notification: { message: Message }) => {
        if (notification.message) {
          addMessage(notification.message);
        }
      });

    return () => {
      echo.leave(`App.Models.User.${user.id}`);
    };
  }, [user, addMessage]);

  return (
    <div className="flex h-screen bg-gray-100 dark:bg-gray-900">
      {/* Sidebar: conversation list */}
      <aside className="w-80 flex-shrink-0 border-r border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
        <ConversationList />
      </aside>

      {/* Main chat area */}
      <main className="flex-1 flex flex-col min-w-0">
        {activeConversationId ? (
          <ChatWindow conversationId={activeConversationId} />
        ) : (
          <EmptyState />
        )}
      </main>
    </div>
  );
}

function EmptyState() {
  return (
    <div className="flex-1 flex items-center justify-center">
      <div className="text-center space-y-4">
        <div className="text-6xl">💬</div>
        <h2 className="text-2xl font-bold text-gray-800 dark:text-gray-100">
          Bem-vindo ao Labzz Chat
        </h2>
        <p className="text-gray-500 dark:text-gray-400">
          Selecione uma conversa para começar
        </p>
      </div>
    </div>
  );
}
