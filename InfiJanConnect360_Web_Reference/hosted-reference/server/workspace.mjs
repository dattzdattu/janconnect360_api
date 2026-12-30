const domains=['cases','projects','programmes','schemes','directory','appointments','tasks','visits','documents','campaigns','batches','audit','officeNotices','households','householdRequests','peopleRecords','organisation','areaRecords','assistance','deliveryTests','contacts','connections','notificationProfile','readNotices','preferences','officeMasters','jobs','jobApplications','workProfiles','donorRecords','bloodRequests'];
const partyDomains=['organisation'];
const recordsAllowed={
 owner:domains,
 representative:['projects','programmes','officeNotices','organisation','audit'],
 officer:['cases','projects','programmes','schemes','directory','appointments','tasks','visits','documents','campaigns','officeNotices','households','householdRequests','assistance','deliveryTests','audit','jobs','jobApplications','workProfiles','donorRecords','bloodRequests'],
 steward:['directory','batches','peopleRecords','areaRecords','households','householdRequests','connections','audit','workProfiles'],
 party:['organisation']
};
const sensitiveDomains={
 jobApplications:['owner','officer'],
 donorRecords:['owner','officer'],
 bloodRequests:['owner','officer'],
 workProfiles:['owner','officer','steward']
};
const visible=(role)=>role==='party'?partyDomains:domains.filter(key=>!sensitiveDomains[key]||sensitiveDomains[key].includes(role));
const membersEditable=['representative','officer','steward','party'];
const json=(value,status=200)=>Response.json(value,{status,headers:{'Cache-Control':'no-store','X-Content-Type-Options':'nosniff'}});
const deny=(message,status)=>json({error:message},status);
const clean=(x,length=100)=>typeof x==='string'?x.trim().slice(0,length):'';
const correctEmail=(x)=>/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(x);
const privateIdentityFields=['epic','aadhaarLast4','identityStatus','photo','dob','anniversary','bloodGroup','address','pin','mobile','email','emergencyName','emergencyPhone','accessibility','genderNote'];
function validProfiles(records){
 if(!Array.isArray(records))return false;
 const used=new Set();
 for(const row of records){
  if(!row||typeof row.id!=='string'||typeof row.title!=='string'||row.title.length>110)return false;
  if(row.aadhaarLast4!==undefined&&(typeof row.aadhaarLast4!=='string'||row.aadhaarLast4!==''&&!/^\d{4}$/.test(row.aadhaarLast4)))return false;
  if(Object.keys(row).some(key=>/aadhaar|aadhar|uidai/i.test(key)&&key!=='aadhaarLast4'))return false;
  if(row.photo&&!(typeof row.photo==='string'&&/^data:image\/jpeg;base64,[A-Za-z0-9+/=]{20,76000}$/.test(row.photo)))return false;
  if(row.epic){
   if(typeof row.epic!=='string'||!(/^[A-Z]{3}\d{7}$/.test(row.epic)))return false;
   if(!row.archived){if(used.has(row.epic))return false;used.add(row.epic);}
  }
 }
 return true;
}
function visibleCollection(row,role){
 const records=JSON.parse(row.records);
 if(row.collection==='organisation'&&role==='party')return records.filter(x=>x.type==='Party administrative desk');
 if(row.collection==='peopleRecords'&&!['owner','steward'].includes(role))return records.map(x=>Object.fromEntries(Object.entries(x).filter(([key])=>!privateIdentityFields.includes(key))));
 return records;
}
const uuid=/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
async function member(db,id,user,email){
 const bound=await db.prepare('SELECT role FROM workspace_members WHERE workspace_id=? AND user_id=?').bind(id,user).first();
 if(bound)return bound;
 const claimed=await db.prepare('UPDATE workspace_members SET user_id=? WHERE workspace_id=? AND email=? AND user_id IS NULL RETURNING role').bind(user,id,email).first();
 return claimed;
}
export async function workspaceApi(request,db){
 const url=new URL(request.url);
 const path=url.pathname.replace(/\/$/,'').split('/').slice(2);
 const [route,id,sub]=path;
 if(route!=='workspaces')return deny('Not found.',404);
 const user=request.headers.get('oai-authenticated-user-id'),email=request.headers.get('oai-authenticated-user-email')?.toLowerCase();
 if(!user||!email)return deny('Sign in with ChatGPT to open a private workspace.',401);
 if(!db)return deny('Workspace database is unavailable.',503);
 const method=request.method;
 if(['POST','PUT','DELETE'].includes(method)&&request.headers.get('Origin')!==url.origin)return deny('Origin mismatch.',403);
 let input={};
 if(['POST','PUT'].includes(method)){
  if(!request.headers.get('Content-Type')?.startsWith('application/json'))return deny('Use JSON.',415);
  if(Number(request.headers.get('Content-Length')||0)>450000)return deny('Request is too large.',413);
  const raw=await request.text();
  if(raw.length>450000)return deny('Request is too large.',413);
  try{input=JSON.parse(raw);}catch{return deny('Invalid JSON.',400);}
  if(!input||typeof input!=='object'||Array.isArray(input))return deny('Invalid data.',400);
 }
 if(!id&&method==='GET'){
  const items=await db.prepare('SELECT w.id,w.name,w.assembly,m.role FROM workspaces w JOIN workspace_members m ON m.workspace_id=w.id WHERE m.user_id=? OR (m.email=? AND m.user_id IS NULL) ORDER BY w.created DESC').bind(user,email).all();
  return json({workspaces:items.results});
 }
 if(!id&&method==='POST'){
  const name=clean(input.name),assembly=clean(input.assembly);
  if(!name||!assembly)return deny('Enter a workspace name and assembly constituency.',400);
  const count=await db.prepare('SELECT COUNT(*) AS total FROM workspaces WHERE owner=?').bind(user).first();
  if(count.total>=10)return deny('Workspace limit reached.',409);
  const workspace=crypto.randomUUID();
  await db.batch([
   db.prepare('INSERT INTO workspaces(id,name,assembly,owner) VALUES(?,?,?,?)').bind(workspace,name,assembly,user),
   db.prepare('INSERT INTO workspace_members(workspace_id,email,user_id,role) VALUES(?,?,?,?)').bind(workspace,email,user,'owner')
  ]);
  return json({id:workspace,name,assembly,role:'owner'},201);
 }
 if(!uuid.test(id||''))return deny('Workspace not found.',404);
 const grant=await member(db,id,user,email);
 if(!grant)return deny('Workspace not found.',404);
 const workspace=await db.prepare('SELECT id,name,assembly,revision FROM workspaces WHERE id=?').bind(id).first();
 if(!workspace)return deny('Workspace not found.',404);
 const role=grant.role;
 if(sub==='assignees'&&method==='GET'){
  if(role==='party')return deny('Assignment access required.',403);
  const list=await db.prepare("SELECT user_id,email,role FROM workspace_members WHERE workspace_id=? AND user_id IS NOT NULL AND role<>'party' ORDER BY email").bind(id).all();
  const labels={owner:'Office Supervisor',representative:'Representative',officer:'Case Officer',steward:'Data Steward'};
  return json({assignees:list.results.map(row=>({
   id:row.user_id,name:row.email.split('@')[0].replace(/[._+-]+/g,' '),role:labels[row.role],status:'Active'
  }))});
 }
 if(sub==='members'){
  if(role!=='owner')return deny('Owner access required.',403);
  if(method==='GET'){
   const list=await db.prepare('SELECT email,role,user_id IS NOT NULL AS active FROM workspace_members WHERE workspace_id=? ORDER BY role,email').bind(id).all();
   return json({members:list.results});
  }
  if(method==='POST'){
   const target=clean(input.email,180).toLowerCase(),nextRole=clean(input.role,20);
   if(!correctEmail(target)||!membersEditable.includes(nextRole)||target===email)return deny('Enter a teammate email and valid role.',400);
   await db.prepare('INSERT INTO workspace_members(workspace_id,email,role) VALUES(?,?,?) ON CONFLICT(workspace_id,email) DO UPDATE SET role=excluded.role WHERE workspace_members.role<>?').bind(id,target,nextRole,'owner').run();
   return json({saved:true},201);
  }
  if(method==='DELETE'){
   const target=clean(url.searchParams.get('email'),180).toLowerCase();
   await db.prepare('DELETE FROM workspace_members WHERE workspace_id=? AND email=? AND role<>?').bind(id,target,'owner').run();
   return json({removed:true});
  }
 }
 if(!sub&&method==='GET'){
  const rows=await db.prepare('SELECT collection,records FROM workspace_state WHERE workspace_id=?').bind(id).all();
  const allowed=visible(role);
  const setup=await db.prepare('SELECT config FROM mla_workspace_settings WHERE workspace_id=?').bind(id).first();
  return json({workspace:{...(setup?JSON.parse(setup.config):{}),...workspace,role},data:Object.fromEntries(rows.results.filter(row=>allowed.includes(row.collection)).map(row=>[row.collection,visibleCollection(row,role)]))});
 }
 if(!sub&&method==='PUT'){
  let updates=Object.entries(input.collections||{});
  if(!updates.length||updates.some(([k])=>!recordsAllowed[role]?.includes(k)))return deny('This role cannot update one or more collections.',403);
  if(updates.some(([,v])=>(!Array.isArray(v)&&(!v||typeof v!=='object'))||JSON.stringify(v).length>290000))return deny('Invalid or oversized collection.',400);
  if(updates.some(([key,rows])=>key==='peopleRecords'&&!validProfiles(rows)))return deny('Review optional citizen identifiers and photo before saving.',400);
  if(role==='party'){
   const proposed=updates[0][1];
   if(!Array.isArray(proposed)||proposed.some(x=>!x||x.type!=='Party administrative desk'))return deny('This role can update party administrative units only.',403);
   const existing=await db.prepare('SELECT records FROM workspace_state WHERE workspace_id=? AND collection=?').bind(id,'organisation').first();
   const office=(existing?JSON.parse(existing.records):[]).filter(x=>x.type!=='Party administrative desk');
   if(proposed.some(x=>office.some(r=>r.id===x.id)))return deny('A reference belongs to an office unit.',409);
   updates=[['organisation',[...office,...proposed]]];
  }
  const revision=input.revision;
  if(!Number.isInteger(revision)||revision!==workspace.revision)return deny('Workspace changed. Reload before retrying.',409);
  const guard=' EXISTS(SELECT 1 FROM workspaces WHERE id=? AND revision=?) AND EXISTS(SELECT 1 FROM workspace_members WHERE workspace_id=? AND user_id=? AND role=?)';
  const check=[id,revision,id,user,role];
  const written=updates.map(([k,v])=>db.prepare('INSERT INTO workspace_state(workspace_id,collection,records) SELECT ?,?,? WHERE'+guard+' ON CONFLICT(workspace_id,collection) DO UPDATE SET records=excluded.records').bind(id,k,JSON.stringify(v),...check));
  written.push(db.prepare('INSERT INTO workspace_events(id,workspace_id,actor,event) SELECT ?,?,?,? WHERE'+guard).bind(crypto.randomUUID(),id,user,'Updated '+updates.map(([k])=>k).join(', '),...check));
  written.push(db.prepare('UPDATE workspaces SET revision=revision+1 WHERE id=? AND'+guard).bind(id,...check));
  const result=await db.batch(written);
  if(!result.at(-1)?.meta?.changes)return deny('Workspace changed. Reload before retrying.',409);
  return json({saved:true,revision:revision+1});
 }
 return deny('Not found.',404);
}
