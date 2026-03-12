'use client';

import { useEffect, useRef, useState, useCallback } from 'react';
import { useChatStore } from '@/store/chatStore';
import { useAuthStore } from '@/store/authStore';
import { messagesApi } from '@/lib/api';
import { getEcho } from '@/lib/echo';
import { Message } from '@/types';
import { formatDistanceToNow } from 'date-fns';
import { ptBR } from 'date-fns/locale';
import { motion, AnimatePresence } from 'framer-motion';
import { Send, Search, MoreVertical, ArrowLeft } from 'lucide-react';
import { clsx } from 'clsx';
import toast from 'react-hot-toast';

interface Props {
  conversationId: number;
}

export function ChatWindow({ conversationId }: Props) {
  const { user } = useAuthStore();
  const {
    messages,
    typingUsers,
    loadMessages,
    addMessage,
    updateMessage,
    setTyping,
    conversations,
  } = useChatStore();

  const [input, setInput] = useState('');
  const [isSearching, setIsSearching] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [isSending, setIsSending] = useState(false);
  const bottomRef = useRef<HTMLDivElement>(null);
  const typingTimeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const convMessages = messages[conversationId] ?? [];
  const convTyping = typingUsers[conversationId] ?? [];
  const conversation = conversations.find((c) => c.id === conversationId);

  // Load messages & subscribe to WebSocket channel
  useEffect(() => {
    loadMessages(conversationId);

    const echo = getEcho();
    const channel = echo.join(`conversation.${conversationId}`);

    channel
      .listen('.message.sent', (e: Message) => {
        if (e.user?.id !== user?.id) {
          addMessage(e);
        }
      })
      .listenForWhisper('typing', (e: { user_id: number; user_name: string }) => {
        if (e.user_id !== user?.id) {
          setTyping(conversationId, e);
        }
      });

    return () => {
      echo.leave(`conversation.${conversationId}`);
    };
  }, [conversationId, user?.id, addMessage, setTyping, loadMessages]);

  // Auto-scroll to bottom on new messages
  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [convMessages.length]);

  const handleSend = async () => {
    if (!input.trim() || isSending) return;
    const content = input.trim();
    setInput('');
    setIsSending(true);

    try {
      const { data } = await messagesApi.send(conversationId, { content });
      addMessage(data);
    } catch {
      toast.error('Erro ao enviar mensagem');
      setInput(content); // Restore on error
    } finally {
      setIsSending(false);
    }
  };

  const handleKeyDown = (e: React.KeyboardEvent) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      handleSend();
    }
  };

  const handleTyping = useCallback(() => {
    const echo = getEcho();
    echo.join(`conversation.${conversationId}`).whisper('typing', {
      user_id: user?.id,
      user_name: user?.name,
    });

    if (typingTimeoutRef.current) clearTimeout(typingTimeoutRef.current);
    typingTimeoutRef.current = setTimeout(() => {
      messagesApi.typing(conversationId).catch(() => {});
    }, 500);
  }, [conversationId, user]);

  return (
    <div className="flex flex-col h-full">
      {/* Header */}
      <header className="flex items-center gap-3 px-4 py-3 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 shadow-sm">
        <div className="flex-1 flex items-center gap-3">
          <div className="w-10 h-10 rounded-full bg-indigo-500 flex items-center justify-center text-white font-bold text-sm">
            {conversation?.name?.[0]?.toUpperCase() ?? '#'}
          </div>
          <div>
            <h2 className="font-semibold text-gray-900 dark:text-white">
              {conversation?.name ?? 'Conversa'}
            </h2>
            <p className="text-xs text-gray-500">
              {conversation?.participants?.length} participantes
            </p>
          </div>
        </div>
        <button
          onClick={() => setIsSearching(!isSearching)}
          className="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700"
          aria-label="Buscar mensagens"
        >
          <Search size={18} className="text-gray-500" />
        </button>
      </header>

      {/* Search bar */}
      <AnimatePresence>
        {isSearching && (
          <motion.div
            initial={{ height: 0 }}
            animate={{ height: 'auto' }}
            exit={{ height: 0 }}
            className="overflow-hidden bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700"
          >
            <div className="px-4 py-2">
              <input
                autoFocus
                type="search"
                placeholder="Buscar mensagens..."
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                className="w-full px-3 py-1.5 text-sm rounded-lg bg-gray-100 dark:bg-gray-700 border-none focus:ring-2 focus:ring-indigo-500 dark:text-white"
              />
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Messages */}
      <div
        className="flex-1 overflow-y-auto p-4 space-y-1 bg-gray-50 dark:bg-gray-900"
        role="log"
        aria-live="polite"
        aria-label="Mensagens"
      >
        {convMessages.map((msg, idx) => {
          const isOwn = msg.user?.id === user?.id;
          const prevMsg = convMessages[idx - 1];
          const showAvatar = !prevMsg || prevMsg.user?.id !== msg.user?.id;

          return (
            <MessageBubble
              key={msg.id}
              message={msg}
              isOwn={isOwn}
              showAvatar={showAvatar}
            />
          );
        })}

        {/* Typing indicator */}
        <AnimatePresence>
          {convTyping.length > 0 && (
            <motion.div
              initial={{ opacity: 0, y: 10 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0 }}
              className="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400"
            >
              <div className="flex gap-1">
                {[0, 1, 2].map((i) => (
                  <motion.span
                    key={i}
                    className="w-2 h-2 rounded-full bg-gray-400"
                    animate={{ y: [0, -4, 0] }}
                    transition={{ repeat: Infinity, delay: i * 0.15, duration: 0.6 }}
                  />
                ))}
              </div>
              <span>
                {convTyping.map((t) => t.user_name).join(', ')} está digitando...
              </span>
            </motion.div>
          )}
        </AnimatePresence>

        <div ref={bottomRef} />
      </div>

      {/* Input */}
      <div className="px-4 py-3 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700">
        <div className="flex items-end gap-2">
          <textarea
            value={input}
            onChange={(e) => {
              setInput(e.target.value);
              handleTyping();
            }}
            onKeyDown={handleKeyDown}
            placeholder="Digite uma mensagem... (Enter para enviar)"
            rows={1}
            className="flex-1 resize-none rounded-2xl bg-gray-100 dark:bg-gray-700 px-4 py-2.5 text-sm text-gray-900 dark:text-white border-none focus:ring-2 focus:ring-indigo-500 max-h-32"
            aria-label="Campo de mensagem"
          />
          <motion.button
            whileTap={{ scale: 0.9 }}
            onClick={handleSend}
            disabled={!input.trim() || isSending}
            className="p-2.5 rounded-full bg-indigo-500 hover:bg-indigo-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            aria-label="Enviar mensagem"
          >
            <Send size={18} className="text-white" />
          </motion.button>
        </div>
      </div>
    </div>
  );
}

function MessageBubble({
  message,
  isOwn,
  showAvatar,
}: {
  message: Message;
  isOwn: boolean;
  showAvatar: boolean;
}) {
  return (
    <motion.div
      initial={{ opacity: 0, y: 8 }}
      animate={{ opacity: 1, y: 0 }}
      className={clsx('flex items-end gap-2', isOwn && 'flex-row-reverse')}
    >
      {/* Avatar */}
      <div className="w-7 flex-shrink-0">
        {showAvatar && !isOwn && (
          <div className="w-7 h-7 rounded-full bg-indigo-400 flex items-center justify-center text-white text-xs font-bold">
            {message.user?.name?.[0]?.toUpperCase()}
          </div>
        )}
      </div>

      <div className={clsx('max-w-xs lg:max-w-md xl:max-w-lg', isOwn && 'items-end flex flex-col')}>
        {showAvatar && !isOwn && (
          <span className="text-xs text-gray-500 mb-1 ml-1">{message.user?.name}</span>
        )}
        <div
          className={clsx(
            'px-4 py-2.5 rounded-2xl text-sm leading-relaxed shadow-sm',
            isOwn
              ? 'bg-indigo-500 text-white rounded-br-sm'
              : 'bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-100 rounded-bl-sm'
          )}
        >
          {message.content}
          {message.is_edited && (
            <span className="ml-1 text-xs opacity-60">(editado)</span>
          )}
        </div>
        <span className="text-xs text-gray-400 mt-0.5 mx-1">
          {formatDistanceToNow(new Date(message.created_at), {
            addSuffix: true,
            locale: ptBR,
          })}
        </span>
      </div>
    </motion.div>
  );
}
