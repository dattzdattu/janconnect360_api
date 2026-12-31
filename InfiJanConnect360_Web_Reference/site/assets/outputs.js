import {publicProjectView} from './operations.js';
import {wards,pollingParts,number,briefingDate} from './constituency.js';
export const reportSets={
 command:[['brief','Constituency scorecard'],['ward','Ward service comparison'],['works','Development & funding'],['welfare','Programme reach'],['sla','Service SLA & escalation'],['notices','Office notice schedules']],
 office:[['sla','Service SLA & escalation'],['workload','Department workload'],['appointments','Appointments & Janata Darbar'],['outreach','Channel delivery'],['imports','Source reconciliation'],['ward','Ward service comparison'],['works','Development & funding'],['welfare','Programme reach'],['households','Household link review'],['notices','Office notice schedules']],
 field:[['visits','Field visit and evidence register'],['tasks','Assignments and follow-ups'],['fieldCases','Assigned request register']],
 citizen:[['citizen','My request statement'],['myAppointments','My appointment statement']],
 public:[['publicworks','Public works summaries'],['publicevents','Community programme calendar']],
 admin:[['imports','Source reconciliation'],['access','Workspace access review'],['audit','Audit activity by event'],['outreach','Channel delivery']]
};
const resolved=(x)=>['Resolved','Closed'].includes(x.status);
const group=(rows,key)=>Object.entries(rows.reduce((m,x)=>{const k=key(x)||'Unassigned';m[k]=(m[k]||0)+1;return m;},Object.create(null)));
const cash=(v)=>'INR '+number(v);
const sum=(rows,key)=>rows.reduce((n,r)=>n+(Number(r[key])||0),0);
const days=(a,b)=>Math.round((Date.parse(b)-Date.parse(a))/86400000);
const qualify=(rows,f)=>rows.filter(r=>{
 const dt=(r.date||r.log?.[0]?.date||'').slice(0,10);
 return (!f.ward||r.locality===f.ward||r.audience===f.ward)&&(!f.from||dt>=f.from)&&(!f.to||dt<=f.to);
});
export function reportFor(key,d,f={}){
 const c=qualify(d.cases,f),p=qualify(d.projects,f),g=qualify(d.programmes,f),a=qualify(d.appointments,f),tasks=qualify(d.tasks,f),visits=qualify(d.visits,f);
 const inScope=wards.filter(w=>!f.ward||w.name===f.ward);
 const open=c.filter(x=>!resolved(x));
 const due=open.filter(x=>x.due&&x.due<briefingDate);
 const synced=qualify(d.batches,f);
 const notices=qualify(d.campaigns,f);
 const late=due.length;
 const fulfilled=c.filter(x=>resolved(x));
 const withDates=fulfilled.filter(x=>x.resolvedAt&&x.date);
 const byWard=()=>inScope.map(w=>{
  const wardCases=c.filter(x=>x.locality===w.name);
  return [w.name,number(w.population),number(w.households),number(w.electors),number(wardCases.length),number(wardCases.filter(resolved).length)];
 });
 const data=(columns,rows,metrics=[],description='')=>({columns,rows,metrics,description});
 switch(key){
  case 'brief':return data(['Measure','Count','Coverage'],[
   ['Population',number(sum(inScope,'population')),'Synthetic constituency model'],
   ['Households',number(sum(inScope,'households')),'Four model residents per household'],
   ['Electoral roll sample',number(sum(inScope,'electors')),'Demo polling-part totals'],
   ['Requests received',number(c.length),'Date and ward filters applied'],
   ['Open requests',number(open.length),number(late)+' past target at demo date'],
   ['Development works',number(p.length),cash(sum(p,'budget'))+' budget'],
   ['Welfare programme attendance',number(sum(g,'attendance')),number(g.length)+' programmes']
  ],[['Population',number(sum(inScope,'population'))],['Open requests',number(open.length)],['Active works',number(p.filter(x=>x.status!=='Completed').length)]]);
  case 'ward':return data(['Ward','Population','Households','Demo elector roll','Requests','Resolved'],byWard(),[['Wards',inScope.length],['Polling parts',inScope.length*4],['Requests',c.length]]);
  case 'sla':return data(['Department','Requests','Open','Overdue','Resolved'],group(c,x=>x.department).map(([k,n])=>[k,n,open.filter(x=>x.department===k).length,due.filter(x=>x.department===k).length,fulfilled.filter(x=>x.department===k).length]),[['Open',open.length],['Overdue',late],['Avg. resolution days',withDates.length?(withDates.reduce((n,x)=>n+days(x.date,x.resolvedAt),0)/withDates.length).toFixed(1):'—']],'Overdue is calculated against 26 December 2026, the demo reporting date.');
  case 'workload':return data(['Assignee','Requests','Open','High / urgent','Past target'],group(c,x=>x.assignee).map(([k,n])=>[k,n,open.filter(x=>x.assignee===k).length,open.filter(x=>x.assignee===k&&['Urgent','High'].includes(x.priority)).length,due.filter(x=>x.assignee===k).length]),[['Requests',c.length],['Open',open.length],['Referred',c.filter(x=>x.status==='Referred').length]]);
  case 'works':return data(['Owning department','Works','Completed','Budget','Recorded spend'],group(p,x=>x.owner).map(([k,n])=>{const pp=p.filter(x=>x.owner===k);return [k,n,pp.filter(x=>x.status==='Completed').length,cash(sum(pp,'budget')),cash(sum(pp,'spent'))];}),[['Works',p.length],['Budget',cash(sum(p,'budget'))],['Spend',cash(sum(p,'spent'))]]);
  case 'welfare':return data(['Programme area','Programmes','Registrations','Attendance'],group(g,x=>x.owner).map(([k,n])=>{const list=g.filter(x=>x.owner===k);return [k,n,sum(list,'registrations'),sum(list,'attendance')];}),[['Programmes',g.length],['Registrations',sum(g,'registrations')],['Attendance',sum(g,'attendance')]]);
  case 'households':{
   const h=(d.households||[]).filter(x=>!f.ward||f.ward===x.locality);
   const q=(d.householdRequests||[]).filter(x=>(!f.ward||h.some(y=>y.id===x.household))&&(!f.from||x.date>=f.from)&&(!f.to||x.date<=f.to));
   return data(['Reference','Household','Relationship','Date submitted','Review status'],q.map(x=>[x.id,x.household,x.relation,x.date,x.status]),[['Households opened',h.length],['Verified links',h.reduce((n,x)=>n+x.members.filter(y=>y.status==='Verified').length,0)],['Pending reviews',q.filter(x=>x.status==='Needs review').length]],'Operational family-association register. The report omits resident names and elector references.');
  }
  case 'notices':{
   const list=(d.officeNotices||[]).filter(x=>(!f.ward||x.audience==='All wards'||x.audience===f.ward)&&(!f.from||x.start>=f.from)&&(!f.to||x.start<=f.to));
   return data(['Reference','Office','Audience','Start date','Cadence','Status'],list.map(x=>[x.id,x.issuer,x.audience,x.start,x.repeat,x.status]),[['Notices',list.length],['Published',list.filter(x=>x.status==='Published').length],['Recurring',list.filter(x=>x.repeat!=='Once').length]]);
  }
  case 'appointments':return data(['Appointment status','Total'],group(a,x=>x.status),[['Appointments',a.length],['Confirmed',a.filter(x=>x.status==='Confirmed').length],['Janata Darbar',a.filter(x=>x.owner==='Janata Darbar').length]]);
  case 'outreach':{
   const rows=['Email','SMS','WhatsApp'].map(ch=>{
    const list=notices.map(x=>x.counts?.[ch]).filter(Boolean);
    return [ch,list.length,sum(list,'eligible'),sum(list,'optouts'),sum(list,'sent'),sum(list,'failed')];
   });
   return data(['Channel','Simulations','Eligible','Suppressed','Delivered','Failed'],rows,[['Notices',notices.length],['Delivered',rows.reduce((n,x)=>n+x[4],0)],['Failed',rows.reduce((n,x)=>n+x[5],0)]],'Counts are simulated delivery events. A person can receive more than one notice or channel.');
  }
  case 'imports':return data(['Source','Batches','Approved','In review','Duplicates','Exceptions'],group(synced,x=>x.feed).map(([k,n])=>{const batches=synced.filter(x=>x.feed===k);const changes=batches.flatMap(x=>x.changes||[]);return [k,n,batches.filter(x=>x.status==='Approved').length,batches.filter(x=>['Review','Needs mapping'].includes(x.status)).length,changes.filter(x=>x.kind==='Duplicate').length,changes.filter(x=>x.kind==='Exception').length];}),[['Source batches',synced.length],['Approved',synced.filter(x=>x.status==='Approved').length],['Awaiting review',synced.filter(x=>['Review','Needs mapping'].includes(x.status)).length]]);
  case 'visits':return data(['Visit','Date','Ward','Outcome','Evidence'],visits.map(x=>[x.id,x.date,x.locality,x.status,x.attachment||x.outcome||'—']),[['Visits',visits.length],['Verified',visits.filter(x=>x.status==='Verified').length],['Evidence attached',visits.filter(x=>x.attachment).length]]);
  case 'tasks':{const list=tasks.filter(x=>x.owner==='Field Coordinator');return data(['Task','Title','Ward','Target','Status'],list.map(x=>[x.id,x.title,x.locality,x.date,x.status]),[['Assignments',list.length],['Completed',list.filter(x=>x.status==='Completed').length]]);}
  case 'fieldCases':case 'citizen':{
   const list=c.filter(x=>key==='citizen'?x.actor==='citizen':x.assignee==='Field Coordinator');
   return data(['Reference','Request','Locality','Status','Follow-up'],list.map(x=>[x.id,x.title,x.locality,x.status,x.due||'—']),[['Requests',list.length],['Open',list.filter(x=>!resolved(x)).length],['Resolved',list.filter(resolved).length]]);
  }
  case 'myAppointments':{const rows=a.filter(x=>x.actor==='citizen');return data(['Reference','Meeting','Date','Time','Status'],rows.map(x=>[x.id,x.owner,x.date,x.time||'—',x.status]),[['Appointments',rows.length],['Confirmed',rows.filter(x=>x.status==='Confirmed').length]]);}
  case 'publicworks':{const list=p.filter(x=>!x.archived).map(publicProjectView);return data(['Work','Ward','Owning department','Status','Progress'],list.map(x=>[x.title,x.locality,x.owner,x.status,x.progress+'%']),[['Works',list.length],['Completed',list.filter(x=>x.status==='Completed').length]]);}
  case 'publicevents':{const list=g.filter(x=>x.status!=='Draft');return data(['Programme','Ward','Date','Venue','Status'],list.map(x=>[x.title,x.locality,x.date,x.venue||'Community venue',x.status]),[['Programmes',list.length],['Open',list.filter(x=>x.status==='Open').length]]);}
  case 'access':return data(['Role','Workspace','Role status','Scope'],d.access.map(x=>[x.title,x.owner,x.status,x.description]),[['Workspaces',d.tenants.length],['Role grants',d.access.length],['Enabled grants',d.access.filter(x=>x.status==='Enabled').length]],'Workspace-wide review. Ward and date filters do not apply to access grants.');
  case 'audit':{const list=qualify(d.audit,f);return data(['Event','Activity count'],group(list,x=>x.title),[['Events',list.length],['Event types',group(list,x=>x.title).length]]);}
  case 'polling':{const list=pollingParts.filter(x=>!f.ward||x.ward===f.ward);return data(['Polling part','Ward','Facility','Sample electors','Revision'],list.map(x=>[x.id,x.ward,x.title,number(x.electors),x.revision]),[['Polling parts',list.length],['Sample electors',number(sum(list,'electors'))]]);}
  default:return data([],[]);
 }
}

function download(blob,filename){
 const url=URL.createObjectURL(blob);
 const a=document.createElement('a');
 a.href=url;a.download=filename;document.body.append(a);a.click();a.remove();
 setTimeout(()=>URL.revokeObjectURL(url),2000);
}
export function csvFile(name,columns,rows){
 const value=(x)=>{
  const v=String(x??'');
  return '"'+(/^[=+@\-\t\r]/.test(v)?"'":'')+v.replaceAll('"','""')+'"';
 };
 download(new Blob(['\uFEFF'+[columns,...rows].map(r=>r.map(value).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8'}),name+'.csv');
}

const ascii=(s)=>String(s??'').normalize('NFKD').replace(/[\u0300-\u036f]/g,'').replace(/[–—]/g,'-').replace(/[‘’]/g,"'").replace(/[“”]/g,'"').replace(/[·•]/g,' / ').replace(/₹/g,'INR ').replace(/[^\x20-\x7E\n]/g,'?');
const pdfText=(s)=>ascii(s).replace(/[()\\]/g,'\\$&');
const ink='0.15 0.10 0.25';
const plum='0.29 0.15 0.48';
function wrap(text,max){
 const lines=[];
 for(const paragraph of ascii(text).split('\n')){
  let line='';
  for(let word of paragraph.split(' ')){
   if(line&&line.length+word.length+1>max){lines.push(line);line='';}
   while(word.length>max){lines.push(word.slice(0,max));word=word.slice(max);}
   line+=(line?' ':'')+word;
  }
  lines.push(line);
 }
 return lines;
}
export function makePdf({title,subtitle='',columns,rows,description='',metrics=[]}){
 const width=595,height=842,left=36,right=559;
 const objects=['','', '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>'];
 const pages=[];
 let stream=[],y=0;
 const out=(s)=>stream.push(s);
 const text=(v,x,y,size=9,bold=false,color=ink)=>out(`BT /${bold?'F2':'F1'} ${size} Tf ${color} rg 1 0 0 1 ${x} ${y} Tm (${pdfText(v)}) Tj ET`);
 const rect=(x,y,w,h,c)=>out(`${c} rg ${x} ${y} ${w} ${h} re f`);
 const columnWidth=(right-left)/Math.max(1,columns.length);
 function start(){
  stream=[];
  rect(0,737,width,105,plum);
  text('InfiJanConnect360',left,805,19,true,'1 1 1');
  text('DEMONSTRATION CONSTITUENCY  /  SYNTHETIC RECORDS',left,783,8,true,'0.94 0.83 0.52');
  wrap(title,66).slice(0,2).forEach((line,i)=>text(line,left,759-i*14,13,true,'1 1 1'));
  y=715;
  wrap(subtitle,95).forEach(line=>{text(line,left,y,9,false,ink);y-=13;});
  y-=8;
 }
 function end(){
  rect(left,40,right-left,1,'0.86 0.82 0.91');
  text('Infipre IT Services (OPC) Pvt. Ltd.  |  Demonstration output',left,27,8,false,ink);
  text(String(pages.length+1),right-15,27,8,true,plum);
  const content=stream.join('\n')+'\n';
  const n=objects.push(`<< /Length ${content.length} >>\nstream\n${content}endstream`);
  const page=objects.push(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${width} ${height}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ${n} 0 R >>`);
  pages.push(page);
 }
 function drawTableRow(row,head=false,index=0){
  const font=head?8.5:8.6;
  const lines=row.map(x=>wrap(x,Math.max(8,Math.floor((columnWidth-13)/(font*.51)))).slice(0,16));
  const h=12+Math.max(1,...lines.map(x=>x.length))*12;
  if(!head&&y-h<63){end();start();drawTableRow(columns,true);}
  rect(left,y-h,right-left,h,head?plum:index%2?'0.96 0.94 0.98':'0.99 0.98 1');
  lines.forEach((col,i)=>col.forEach((ln,j)=>text(ln,left+i*columnWidth+6,y-15-j*12,font,head,head?'1 1 1':ink)));
  y-=h;
 }
 start();
 if(metrics.length){
  const w=(right-left)/metrics.length;
  metrics.forEach(([label,value],i)=>{
   rect(left+w*i,y-45,w-6,44,'0.94 0.91 0.98');
   text(label,left+w*i+8,y-15,8,true,plum);
   text(value,left+w*i+8,y-33,13,true,ink);
  });y-=59;
 }
 if(description){wrap(description,96).forEach(line=>{text(line,left,y,9);y-=13;});y-=10;}
 if(columns.length)drawTableRow(columns,true);
 rows.forEach((r,i)=>drawTableRow(r,false,i));
 if(!rows.length)drawTableRow(['No matching records.']);
 end();
 objects[0]='<< /Type /Catalog /Pages 2 0 R >>';
 objects[1]=`<< /Type /Pages /Count ${pages.length} /Kids [${pages.map(x=>x+' 0 R').join(' ')}] >>`;
 let pdf='%PDF-1.4\n';const offsets=[0];
 objects.forEach((obj,i)=>{offsets.push(pdf.length);pdf+=`${i+1} 0 obj\n${obj}\nendobj\n`;});
 const locator=pdf.length;
 pdf+=`xref\n0 ${offsets.length}\n0000000000 65535 f \n${offsets.slice(1).map(n=>String(n).padStart(10,'0')+' 00000 n \n').join('')}trailer\n<< /Size ${offsets.length} /Root 1 0 R >>\nstartxref\n${locator}\n%%EOF\n`;
 return pdf;
}
export function pdfFile(filename,document){
 download(new Blob([makePdf(document)],{type:'application/pdf'}),filename+'.pdf');
}
