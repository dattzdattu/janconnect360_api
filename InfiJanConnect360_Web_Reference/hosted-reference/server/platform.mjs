const platformApps=['command','office','field','citizen','public','admin'];
const platformLanguages=['en','hi','mr','kok','kn','tcy'];
const platformCategories=['Getting started','Account and access','Citizen services','Reports','Troubleshooting'];
const platformModules=['Citizen records','Requests','Scheme assistance','Development works','Programmes','Notifications','Reports'];

export async function platformApi(request, env){
 const u=new URL(request.url), [, , , action]=u.pathname.replace(/\/$/,'').split('/');
 const db=env.DB;
 if(!db)return deny('Platform storage is unavailable.',503);
 const method=request.method;
 if(action==='faqs'&&method==='GET'&&!u.searchParams.has('manage')){
  const rows=(await db.prepare('SELECT id,item FROM platform_faqs ORDER BY id').all()).results.map(x=>JSON.parse(x.item));
  return json({faqs:rows.filter(x=>x.status==='Published'),hidden:rows.filter(x=>x.status!=='Published').map(x=>x.id)});
 }
 const user=request.headers.get('oai-authenticated-user-id');
 const email=request.headers.get('oai-authenticated-user-email')?.trim().toLowerCase();
 if(!user||!email)return deny('Sign in with ChatGPT to manage the platform.',401);
 if(!env.PLATFORM_ADMIN_EMAIL||env.PLATFORM_ADMIN_EMAIL.trim().toLowerCase()!==email)return deny('Platform administrator access is required.',403);
 if(action==='access'&&method==='GET')return json({admin:true});
 if(action==='mla'&&method==='GET'){
  const workspaces=(await db.prepare('SELECT w.id,w.name,w.assembly,m.code FROM mla_workspace_settings m JOIN workspaces w ON w.id=m.workspace_id ORDER BY w.created DESC LIMIT 100').all()).results;
  return json({workspaces});
 }
 if(action==='faqs'&&method==='GET'){
  const rows=(await db.prepare('SELECT item FROM platform_faqs ORDER BY id').all()).results;
  return json({faqs:rows.map(x=>JSON.parse(x.item))});
 }
 if(!['POST','PUT'].includes(method))return deny('Not found.',404);
 if(request.headers.get('Origin')!==u.origin)return deny('Origin mismatch.',403);
 if(!request.headers.get('Content-Type')?.startsWith('application/json'))return deny('Use JSON.',415);
 const raw=await request.text();
 if(raw.length>35000)return deny('Request is too large.',413);
 let v;
 try{v=JSON.parse(raw);}catch{return deny('Invalid JSON.',400);}
 if(!v||typeof v!=='object'||Array.isArray(v))return deny('Invalid data.',400);
 if(action==='faqs'&&method==='PUT'){
  const faq={id:clean(v.id,80),question:clean(v.question,140),answer:clean(v.answer,1500),category:clean(v.category,60),
   language:clean(v.language,10),status:clean(v.status,20),apps:Array.isArray(v.apps)?[...new Set(v.apps)]:[]};
  if(!/^FAQ-[A-Za-z0-9-]{1,70}$/.test(faq.id)||!faq.question||!faq.answer||!platformCategories.includes(faq.category)||!platformLanguages.includes(faq.language)||
   !['Draft','Published','Archived'].includes(faq.status)||!faq.apps.length||faq.apps.some(x=>!platformApps.includes(x)))return deny('Complete the FAQ, language, audience and publication status.',400);
  await db.prepare('INSERT INTO platform_faqs (id,item) VALUES (?,?) ON CONFLICT(id) DO UPDATE SET item=excluded.item').bind(faq.id,JSON.stringify(faq)).run();
  return json({faq});
 }
 if(action==='mla'&&method==='POST'){
  const cfg={name:clean(v.name),code:clean(v.code,24).toUpperCase(),representative:clean(v.representative),assembly:clean(v.assembly),district:clean(v.district),state:clean(v.state),
   localBody:clean(v.localBody),termStart:clean(v.termStart,10),termEnd:clean(v.termEnd,10),language:clean(v.language,10),
   modules:Array.isArray(v.modules)?[...new Set(v.modules)]:[],noticeMode:clean(v.noticeMode,28),contact:clean(v.contact,180),wardCount:Number(v.wardCount),boothCount:Number(v.boothCount)};
  const owner=clean(v.ownerEmail,180).toLowerCase();
  const invites=[['representative',v.representativeEmail],['officer',v.officerEmail],['steward',v.stewardEmail]].map(([role,value])=>({role,email:clean(value,180).toLowerCase()})).filter(x=>x.email);
  const dates=[cfg.termStart,cfg.termEnd].filter(Boolean);
  const dateInvalid=dates.some(x=>!/^\d{4}-\d{2}-\d{2}$/.test(x)||Number.isNaN(Date.parse(x)))||(cfg.termStart&&cfg.termEnd&&cfg.termEnd<cfg.termStart);
  if(!cfg.name||!cfg.representative||!cfg.assembly||!cfg.district||!cfg.state||!/^[A-Z0-9-]{3,24}$/.test(cfg.code)||!correctEmail(owner)||dateInvalid||
   !platformLanguages.includes(cfg.language)||!cfg.modules.length||cfg.modules.some(x=>!platformModules.includes(x))||
   !['In-app only','In-app and delivery previews'].includes(cfg.noticeMode)||
   !Number.isInteger(cfg.wardCount)||cfg.wardCount<1||cfg.wardCount>1000||!Number.isInteger(cfg.boothCount)||cfg.boothCount<1||cfg.boothCount>10000||
   invites.some(x=>!correctEmail(x.email))||new Set([owner,...invites.map(x=>x.email)]).size!==invites.length+1)return deny('Check the constituency profile, dates, team email addresses and enabled modules.',400);
  const duplicate=await db.prepare('SELECT workspace_id FROM mla_workspace_settings WHERE code=?').bind(cfg.code).first();
  if(duplicate)return deny('A workspace already uses this constituency code.',409);
  const id=crypto.randomUUID();
  await db.batch([
   db.prepare('INSERT INTO workspaces(id,name,assembly,owner) VALUES(?,?,?,?)').bind(id,cfg.name,cfg.assembly,user),
   db.prepare('INSERT INTO mla_workspace_settings(workspace_id,code,config) VALUES(?,?,?)').bind(id,cfg.code,JSON.stringify(cfg)),
   db.prepare('INSERT INTO workspace_members(workspace_id,email,user_id,role) VALUES(?,?,?,?)').bind(id,owner,owner===email?user:null,'owner'),
   ...invites.map(x=>db.prepare('INSERT INTO workspace_members(workspace_id,email,role) VALUES(?,?,?)').bind(id,x.email,x.role))
  ]);
  return json({id,name:cfg.name,code:cfg.code,assembly:cfg.assembly},201);
 }
 return deny('Not found.',404);
}
