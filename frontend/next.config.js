/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  images: {
    domains: ['localhost', 'labzz.com'],
  },
  async rewrites() {
    return [
      {
        source: '/api/:path*',
        destination: `${process.env.NEXT_PUBLIC_API_URL}/:path*`,
      },
    ];
  },
  i18n: {
    locales: ['en', 'pt', 'es'],
    defaultLocale: 'pt',
  },
};

module.exports = nextConfig;
