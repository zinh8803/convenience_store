const { getDefaultConfig } = require('expo/metro-config')
const http = require('node:http')
const config = getDefaultConfig(__dirname)
config.server.enhanceMiddleware = (middleware) => (req, res, next) => {
  if (!req.url.startsWith('/api/v1/')) return middleware(req, res, next)
  const proxy = http.request(
    {
      hostname: '127.0.0.1',
      port: 8000,
      path: req.url,
      method: req.method,
      headers: { ...req.headers, host: '127.0.0.1:8000' },
    },
    (upstream) => {
      res.writeHead(upstream.statusCode, upstream.headers)
      upstream.pipe(res)
    },
  )
  proxy.on('error', () => {
    res.writeHead(502)
    res.end()
  })
  req.pipe(proxy)
}
module.exports = config
