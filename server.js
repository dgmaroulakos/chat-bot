import { readFile } from 'node:fs/promises'
import { createServer } from 'node:http'

const assets = new Map([
  ['/', ['index.html', 'text/html']],
  ['/ustudies-logo.svg', ['ustudies-logo.svg', 'image/svg+xml']],
  ['/style.css', ['style.css', 'text/css']],
  ['/chat.js', ['chat.js', 'text/javascript']],
  ['/topics.js', ['topics.js', 'text/javascript']],
])

createServer(async (request, response) => {
  const asset = assets.get(request.url.split('?')[0])
  if (!asset) {
    response.writeHead(404).end()
    return
  }

  const [file, type] = asset
  try {
    const content = await readFile(new URL(`./public/${file}`, import.meta.url))
    response.writeHead(200, { 'Content-Type': `${type}; charset=utf-8` }).end(content)
  } catch {
    response.writeHead(500).end()
  }
}).listen(Number(process.env.PORT ?? 3000), '0.0.0.0')
