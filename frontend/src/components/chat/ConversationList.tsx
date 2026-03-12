'use client';

import { useEffect, useState } from 'react';
import { useChatStore } from '@/store/chatStore';
import { useAuthStore } from '@/store/authStore';
import { Conversation, User } from '@/types';
import { formatDistanceToNow } from 'date-fns';
import { ptBR } from 'date-fns/locale';
import { clsx } from 'clsx';
import { Search, Plus, LogOut } from 'lucide-react';
import { motion, AnimatePresence } from 'framer-motion';
import { usersApi, conversationsApi } from '@/lib/api';
import toast from 'react-hot-toast';

export function ConversationList() {
  const { conversations, activeConversationId, setActiveConversation, loadConversations } = useChatStore();
  const { user, logout } = useAuthStore();
  const [search, setSearch] = useState('');
  const [showNewChat, setShowNewChat] = useState(false);
  const [users, setUsers] = useState<User[]>([]);

  const filtered = conversations.filter((c) =>
    getConversationName(c, user?.id).toLowerCase().includes(search.toLowerCase())
  );

  const handleNewDirectChat = async (otherUser: User) => {
    try {
      const { data } = await conversationsApi.create({
        type: 'direct',
        participants: [otherUser.id],
      });
      await loadConversations();
      setActiveConversation(data.id);
      setShowNewChat(false);
    } catch {
      toast.error('Erro ao criar conversa');
    }
  };

  const handleSearchUsers = async (q: string) => {
    if (!q) { setUsers([]); return; }
    const { data } = await usersApi.list(q);
    setUsers(data.data);
  };

  return (
    <div className="flex flex-col h-full">
      {/* Header */}
      <div className="p-4 border-b border-gray-200 dark:border-gray-700">
        <div className="flex items-center justify-between mb-3">
          <h1 className="text-xl font-bold text-gray-900 dark:text-white">Chats</h1>
          <div className="flex gap-2">
            <button
              onClick={() => setShowNewChat(!showNewChat)}
              className="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
              aria-label="Nova conversa"
            >
              <Plus size={20} className="text-gray-600 dark:text-gray-400" />
            </button>
            <button
              onClick={logout}
              className="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
              aria-label="Sair"
            >
              <LogOut size={20} className="text-gray-600 dark:text-gray-400" />
            </button>
          </div>
        </div>

        {/* Search */}
        <div className="relative">
          <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
          <input
            type="search"
            placeholder="Buscar conversas..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="w-full pl-9 pr-4 py-2 text-sm rounded-lg bg-gray-100 dark:bg-gray-700 border-none focus:ring-2 focus:ring-indigo-500 dark:text-white"
            aria-label="Buscar conversas"
          />
        </div>
      </div>

      {/* New chat user search */}
      <AnimatePresence>
        {showNewChat && (
          <motion.div
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: 'auto', opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            className="border-b border-gray-200 dark:border-gray-700 overflow-hidden"
          >
            <div className="p-3">
              <input
                type="search"
                placeholder="Buscar usuários..."
                onChange={(e) => handleSearchUsers(e.target.value)}
                className="w-full px-3 py-2 text-sm rounded-lg bg-gray-100 dark:bg-gray-700 border-none focus:ring-2 focus:ring-indigo-500 dark:text-white"
              />
              {users.map((u) => (
                <button
                  key={u.id}
                  onClick={() => handleNewDirectChat(u)}
                  className="w-full flex items-center gap-3 p-2 mt-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700"
                >
                  <UserAvatar user={u} size="sm" />
                  <div className="text-left">
                    <p className="text-sm font-medium dark:text-white">{u.name}</p>
                    <p className="text-xs text-gray-500">{u.email}</p>
                  </div>
                </button>
              ))}
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Conversation items */}
      <div className="flex-1 overflow-y-auto" role="list" aria-label="Lista de conversas">
        <AnimatePresence initial={false}>
          {filtered.map((conv) => (
            <motion.div
              key={conv.id}
              initial={{ opacity: 0, x: -20 }}
              animate={{ opacity: 1, x: 0 }}
              exit={{ opacity: 0, x: -20 }}
              role="listitem"
            >
              <ConversationItem
                conversation={conv}
                currentUserId={user?.id}
                isActive={conv.id === activeConversationId}
                onClick={() => setActiveConversation(conv.id)}
              />
            </motion.div>
          ))}
        </AnimatePresence>

        {filtered.length === 0 && (
          <div className="text-center py-8 text-gray-500 dark:text-gray-400 text-sm">
            Nenhuma conversa encontrada
          </div>
        )}
      </div>

      {/* Current user footer */}
      <div className="p-3 border-t border-gray-200 dark:border-gray-700 flex items-center gap-3">
        {user && <UserAvatar user={user} size="sm" />}
        <div className="flex-1 min-w-0">
          <p className="text-sm font-medium text-gray-900 dark:text-white truncate">{user?.name}</p>
          <p className="text-xs text-green-500">Online</p>
        </div>
      </div>
    </div>
  );
}

function ConversationItem({
  conversation,
  currentUserId,
  isActive,
  onClick,
}: {
  conversation: Conversation;
  currentUserId?: number;
  isActive: boolean;
  onClick: () => void;
}) {
  const name = getConversationName(conversation, currentUserId);
  const latestMsg = conversation.latest_message;

  return (
    <button
      onClick={onClick}
      className={clsx(
        'w-full flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors text-left',
        isActive && 'bg-indigo-50 dark:bg-indigo-900/20 border-r-2 border-indigo-500'
      )}
      aria-selected={isActive}
    >
      {/* Avatar */}
      <div className="relative flex-shrink-0">
        {conversation.type === 'direct' ? (
          <UserAvatar
            user={conversation.participants.find((p) => p.id !== currentUserId) ?? conversation.participants[0]}
            size="md"
          />
        ) : (
          <GroupAvatar />
        )}
      </div>

      {/* Content */}
      <div className="flex-1 min-w-0">
        <div className="flex items-center justify-between">
          <span className="text-sm font-semibold text-gray-900 dark:text-white truncate">{name}</span>
          {latestMsg && (
            <span className="text-xs text-gray-400 flex-shrink-0 ml-1">
              {formatDistanceToNow(new Date(latestMsg.created_at), {
                addSuffix: false,
                locale: ptBR,
              })}
            </span>
          )}
        </div>
        <div className="flex items-center justify-between">
          <p className="text-xs text-gray-500 dark:text-gray-400 truncate">
            {latestMsg?.content ?? 'Sem mensagens'}
          </p>
          {conversation.unread_count > 0 && (
            <span className="ml-2 bg-indigo-500 text-white text-xs rounded-full px-2 py-0.5 flex-shrink-0">
              {conversation.unread_count > 99 ? '99+' : conversation.unread_count}
            </span>
          )}
        </div>
      </div>
    </button>
  );
}

function UserAvatar({ user, size = 'md' }: { user: User; size?: 'sm' | 'md' }) {
  const sizeClass = size === 'sm' ? 'w-8 h-8 text-xs' : 'w-10 h-10 text-sm';
  return (
    <div className="relative">
      {user?.avatar ? (
        <img
          src={user.avatar}
          alt={user.name}
          className={clsx('rounded-full object-cover', sizeClass)}
        />
      ) : (
        <div
          className={clsx(
            'rounded-full bg-indigo-500 flex items-center justify-center text-white font-semibold',
            sizeClass
          )}
          aria-label={user?.name}
        >
          {user?.name?.[0]?.toUpperCase()}
        </div>
      )}
      {user?.is_online && (
        <span className="absolute bottom-0 right-0 w-2.5 h-2.5 bg-green-500 rounded-full border-2 border-white dark:border-gray-800" />
      )}
    </div>
  );
}

function GroupAvatar() {
  return (
    <div className="w-10 h-10 rounded-full bg-gradient-to-br from-purple-500 to-indigo-600 flex items-center justify-center text-white text-sm font-bold">
      G
    </div>
  );
}

function getConversationName(conv: Conversation, currentUserId?: number): string {
  if (conv.name) return conv.name;
  if (conv.type === 'direct') {
    const other = conv.participants?.find((p) => p.id !== currentUserId);
    return other?.name ?? 'Conversa';
  }
  return 'Grupo';
}
