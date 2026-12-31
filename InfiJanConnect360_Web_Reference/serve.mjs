import {createServer} from 'node:http';
import {createReadStream} from 'node:fs';
import {stat} from 'node:fs/promises';
import {extname,resolve,sep} from 'node:path';
import {fileURLToPath} from 'node:url';
import {readFileSync} from 'node:fs';

const config=JSON.parse(readFileSync(new URL('./prototype.json',import.meta.url),'utf8'));
const root=fileURLToPath(new URL('./site/',import.meta.url)).replace(/[\\/]$/,'');
const port=Number(process.argv[2]||config.port);
if(!Number.isInteger(port)||port<1||port>65535)throw new Error('Provide a port from 1 to 65535.');

const mime={
 '.html':'text/html; charset=utf-8',
 '.css':'text/css; charset=utf-8',
 '.js':'text/javascript; charset=utf-8',
 '.mjs':'text/javascript; charset=utf-8',
 '.webp':'image/webp',
 '.pdf':'application/pdf',
 '.csv':'text/csv; charset=utf-8',
 '.xlsx':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
 '.ttf':'font/ttf',
 '.wasm':'application/wasm',
 '.gz':'application/gzip',
};
function json(response,status,body){
 response.writeHead(status,{'Content-Type':'application/json; charset=utf-8'});
 response.end(JSON.stringify(body));
}
const hosted='https://infijanconnect360-demo.yatinkanekar.chatgpt.site';
const server=createServer(async (request,response)=>{
 try{
  const url=new URL(request.url,'http://localhost');
  const pathname=decodeURIComponent(url.pathname);
  if(pathname==='/api/platform/faqs'&&request.method==='GET')return json(response,200,{faqs:[],hidden:[]});
  if(pathname.startsWith('/api/'))return json(response,503,{error:'Open the hosted prototype for signed-in workspace services.'});
  if(!['GET','HEAD'].includes(request.method)){response.writeHead(405).end();return;}
  if(/^\/(?:workspaces(?:\/|$)|sign(?:in|out)-with-chatgpt$)/.test(pathname)||
     pathname==='/admin/'&&url.searchParams.get('manage')==='platform'||
     /^\/(?:office|command)\/$/.test(pathname)&&url.searchParams.has('workspace')){
   const target=new URL(hosted);
   target.pathname=url.pathname;
   target.search=url.search;
   response.writeHead(302,{Location:target.href}).end();
   return;
  }
  let file=resolve(root,'.'+pathname);
  if(file!==root&&!file.startsWith(root+sep)){response.writeHead(403).end();return;}
  let info=await stat(file);
  if(info.isDirectory()){
   if(!pathname.endsWith('/')){response.writeHead(302,{Location:url.pathname+'/'+url.search}).end();return;}
   file=resolve(file,'index.html');
   info=await stat(file);
  }
  if(!info.isFile()){response.writeHead(404).end();return;}
  response.writeHead(200,{'Content-Type':mime[extname(file)]||'application/octet-stream','Content-Length':info.size,'X-Content-Type-Options':'nosniff','Cache-Control':'no-cache'});
  if(request.method==='HEAD')response.end();
  else createReadStream(file).on('error',()=>response.destroy()).pipe(response);
 }catch(error){
  response.writeHead(error.code==='ENOENT'||error.code==='ENOTDIR'?404:error instanceof URIError?400:500).end();
 }
});
server.listen(port,'127.0.0.1',()=>console.log(config.name+'\nOpen http://127.0.0.1:'+port+'/'));
