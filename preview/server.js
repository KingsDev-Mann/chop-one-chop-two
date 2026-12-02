const http = require('http');
const fs = require('fs');
const path = require('path');
const root = path.resolve(__dirname, '..');
const types = {'.html':'text/html; charset=utf-8','.css':'text/css; charset=utf-8','.js':'text/javascript; charset=utf-8','.jpg':'image/jpeg','.jpeg':'image/jpeg','.png':'image/png','.mp4':'video/mp4'};
const server = http.createServer((req,res)=>{
  const requestPath = decodeURIComponent((req.url||'/').split('?')[0]);
  const assetAliases = {'/app.js':'preview/app.js','/styles.css':'preview/styles.css'};
  const relative = requestPath === '/' ? 'preview/index.html' : assetAliases[requestPath] || requestPath.replace(/^\/+/, '');
  const file = path.resolve(root, relative);
  if (!file.startsWith(root + path.sep)) { res.writeHead(403); return res.end('Forbidden'); }
  fs.readFile(file,(err,data)=>{ if(err){res.writeHead(404);return res.end('Not found');} res.writeHead(200,{'Content-Type':types[path.extname(file).toLowerCase()]||'application/octet-stream','X-Content-Type-Options':'nosniff'});res.end(data); });
});
server.listen(process.env.PORT||4173,'127.0.0.1',()=>console.log(`Preview ready at http://127.0.0.1:${process.env.PORT||4173}`));
