'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';
import Link from 'next/link';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { authApi } from '@/lib/api';
import { useAuthStore } from '@/store/authStore';
import { motion } from 'framer-motion';
import toast from 'react-hot-toast';

const schema = z.object({
  email: z.string().email('Email inválido'),
  password: z.string().min(1, 'Senha obrigatória'),
});

type FormData = z.infer<typeof schema>;

export default function LoginPage() {
  const router = useRouter();
  const { setAuth } = useAuthStore();
  const [is2FA, setIs2FA] = useState(false);
  const [tempToken, setTempToken] = useState('');
  const [otp, setOtp] = useState('');

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<FormData>({ resolver: zodResolver(schema) });

  const onSubmit = async (data: FormData) => {
    try {
      const res = await authApi.login(data);

      if (res.data.two_factor_required) {
        setTempToken(res.data.temp_token);
        setIs2FA(true);
        return;
      }

      setAuth(res.data.user, res.data.token);
      router.push('/chat');
    } catch (err: any) {
      toast.error(err.response?.data?.message ?? 'Credenciais inválidas');
    }
  };

  const handle2FA = async () => {
    try {
      localStorage.setItem('auth_token', tempToken);
      const res = await authApi.verify2fa(otp);
      setAuth(res.data.user, res.data.token);
      router.push('/chat');
    } catch {
      toast.error('Código inválido');
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-gradient-to-br from-indigo-50 via-white to-purple-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 p-4">
      <motion.div
        initial={{ opacity: 0, y: 30 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.5 }}
        className="w-full max-w-md"
      >
        {/* Logo */}
        <div className="text-center mb-8">
          <div className="text-5xl mb-2">💬</div>
          <h1 className="text-3xl font-bold text-gray-900 dark:text-white">Labzz Chat</h1>
          <p className="text-gray-500 dark:text-gray-400 mt-1">
            Conecte-se com sua equipe em tempo real
          </p>
        </div>

        <div className="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8">
          {!is2FA ? (
            <>
              <h2 className="text-xl font-semibold text-gray-900 dark:text-white mb-6">
                Entrar na sua conta
              </h2>

              <form onSubmit={handleSubmit(onSubmit)} noValidate className="space-y-5">
                <div>
                  <label htmlFor="email" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Email
                  </label>
                  <input
                    id="email"
                    type="email"
                    autoComplete="email"
                    {...register('email')}
                    className="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                    aria-describedby={errors.email ? 'email-error' : undefined}
                    aria-invalid={!!errors.email}
                  />
                  {errors.email && (
                    <p id="email-error" className="mt-1 text-sm text-red-500" role="alert">
                      {errors.email.message}
                    </p>
                  )}
                </div>

                <div>
                  <label htmlFor="password" className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Senha
                  </label>
                  <input
                    id="password"
                    type="password"
                    autoComplete="current-password"
                    {...register('password')}
                    className="w-full px-4 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                    aria-describedby={errors.password ? 'pass-error' : undefined}
                    aria-invalid={!!errors.password}
                  />
                  {errors.password && (
                    <p id="pass-error" className="mt-1 text-sm text-red-500" role="alert">
                      {errors.password.message}
                    </p>
                  )}
                </div>

                <motion.button
                  whileTap={{ scale: 0.97 }}
                  type="submit"
                  disabled={isSubmitting}
                  className="w-full py-3 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold disabled:opacity-60 disabled:cursor-not-allowed transition-colors"
                >
                  {isSubmitting ? 'Entrando...' : 'Entrar'}
                </motion.button>
              </form>

              <p className="mt-6 text-center text-sm text-gray-600 dark:text-gray-400">
                Não tem uma conta?{' '}
                <Link href="/auth/register" className="text-indigo-600 hover:text-indigo-700 font-medium">
                  Cadastre-se
                </Link>
              </p>
            </>
          ) : (
            <div className="space-y-5">
              <div className="text-center">
                <div className="text-4xl mb-3">🔐</div>
                <h2 className="text-xl font-semibold dark:text-white">Verificação em duas etapas</h2>
                <p className="text-sm text-gray-500 mt-1">
                  Digite o código do seu app autenticador
                </p>
              </div>

              <input
                type="text"
                inputMode="numeric"
                maxLength={6}
                value={otp}
                onChange={(e) => setOtp(e.target.value.replace(/\D/g, ''))}
                placeholder="000000"
                className="w-full text-center text-2xl tracking-widest px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-indigo-500"
                aria-label="Código OTP"
              />

              <motion.button
                whileTap={{ scale: 0.97 }}
                onClick={handle2FA}
                disabled={otp.length !== 6}
                className="w-full py-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold disabled:opacity-60 transition-colors"
              >
                Verificar
              </motion.button>

              <button
                onClick={() => setIs2FA(false)}
                className="w-full text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300"
              >
                Voltar ao login
              </button>
            </div>
          )}
        </div>
      </motion.div>
    </div>
  );
}
