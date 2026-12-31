(() => {
'use strict';
const config = JSON.parse(document.getElementById('portable-config').textContent);
const browserLocation = window.location;
const app = document.getElementById('app');
const fileEntry = new URL(browserLocation.href);
fileEntry.search = '';
fileEntry.hash = '';
const initialQuery = new URLSearchParams(browserLocation.search);
const requestedPath = initialQuery.get('_route');
const appPath = config.routes.includes(requestedPath) ? requestedPath : config.start;
const hosted = 'https://infijanconnect360-demo.yatinkanekar.chatgpt.site';
const virtualOrigin = 'https://prototype.invalid';

function resolveLink(value) {
  if (!value.startsWith('/') || value.startsWith('//')) return value;
  const target = new URL(value, virtualOrigin);
  if (target.pathname.startsWith('/assets/')) {
    return new URL('site' + target.pathname + target.search + target.hash, fileEntry).href;
  }
  if (!config.routes.includes(target.pathname) || target.searchParams.has('workspace') || target.searchParams.has('manage')) {
    return hosted + target.pathname + target.search + target.hash;
  }
  const page = new URL(fileEntry.href);
  page.search = target.search;
  if (target.pathname !== config.start) page.searchParams.set('_route', target.pathname);
  page.hash = target.hash;
  return page.href;
}
const location = {
  get pathname() { return appPath; },
  get search() { return browserLocation.search; },
  get hash() { return browserLocation.hash; },
  set hash(value) { browserLocation.hash = value; },
  assign(value) { browserLocation.assign(resolveLink(value)); },
  replace(value) { browserLocation.replace(resolveLink(value)); },
};

let fallback = {};
const sessionPrefix = 'InfiJanConnect360:';
try {
  if (window.name.startsWith(sessionPrefix)) fallback = JSON.parse(window.name.slice(sessionPrefix.length));
} catch {}
function storage(kind) {
  const prefix = config.start + kind + ':';
  const read = (key) => fallback[prefix + key] ?? null;
  function write(key, value) {
    if (value == null) delete fallback[prefix + key];
    else fallback[prefix + key] = value;
    try { window.name = sessionPrefix + JSON.stringify(fallback); } catch {}
  }
  return {
    getItem(key) {
      try { return window[kind].getItem(key) ?? read(key); }
      catch { return read(key); }
    },
    setItem(key, value) {
      try { window[kind].setItem(key, String(value)); write(key, null); }
      catch { write(key, String(value)); }
    },
    removeItem(key) {
      try { window[kind].removeItem(key); } catch {}
      write(key, null);
    },
  };
}
const localStorage = storage('localStorage');
const sessionStorage = storage('sessionStorage');

function paint(html) {
  const template = document.createElement('template');
  template.innerHTML = html;
  for (const el of template.content.querySelectorAll('[href],[src]')) {
    for (const attr of ['href', 'src']) {
      const value = el.getAttribute(attr);
      if (value?.startsWith('/')) el.setAttribute(attr, resolveLink(value));
    }
  }
  app.replaceChildren(template.content);
}

const fetch = async (url, options) => {
  if (url === '/api/platform/faqs') return Response.json({faqs:[],hidden:[]});
  if (url.startsWith('/api/')) return Response.json({error:'Open the hosted prototype for private workspace services.'},{status:503});
  return window.fetch(resolveLink(url), options);
};

const portableModules = Object.create(null);
portableModules["community.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const demoStaff=[
 {id:'Office Manager',name:'Anjali Desai',role:'Office Manager'},
 {id:'Case Officer',name:'Siddharth Naik',role:'Case Officer'},
 {id:'Field Coordinator',name:'Neel Gaonkar',role:'Field Coordinator'},
 {id:'Data Steward',name:'Kavita Sawant',role:'Data Steward'},
 {id:'Scheme navigator',name:'Nisha Prabhu',role:'Scheme navigator'},
 {id:'Programme Officer',name:'Rohan Fernandes',role:'Programme Officer'},
 {id:'Ward service desk',name:'Maya Pereira',role:'Ward service desk'}
];
const donorGroups=['A+','A−','B+','B−','AB+','AB−','O+','O−','Not sure'];
const aidStates=['New','Assigned','Coordinating','Referred','Closed'];
const jobsStates=['Draft','Open','Closed','Archived'];
const applicationStates=['Received','Under review','Shortlisted','Interview','Placed','Closed','Withdrawn'];
const workKinds=['Employed','Self-employed','Business owner','Freelance','Student','Seeking work','Retired','Other'];
const types=['Full-time','Part-time','Apprenticeship','Internship','Contract','Training'];
const samples=[
 ['Front desk assistant','Goa Community Skills Centre','Full-time','Office coordination, telephone enquiries and basic record keeping.','Working knowledge of spreadsheets and local languages.','2027-03-01'],
 ['Electrical technician apprentice','Riverside Services Cooperative','Apprenticeship','Join a supervised maintenance team for local building and facility work.','Interest in electrical maintenance or related vocational training.','2027-02-15'],
 ['Bookkeeping trainee','Sankhali Enterprise Desk','Internship','Interest in invoice filing, reconciliations and practical bookkeeping.','Basic numerical and computer skills.','2027-02-20']
];
function layerCommunity(d,{privateSpace=false}={}){
 d.officeMasters??={};
 d.jobs??=privateSpace?[]:samples.map(([title,employer,type,description,eligibility,deadline],i)=>({id:'JOB-'+(101+i),title,employer,type,description,eligibility,deadline,date:'2026-12-20',status:'Open',locality:['Ward 01 · Town Centre','Ward 02 · Riverside','Ward 01 · Town Centre'][i],pay:'Discuss with the employer',vacancies:2+i}));
 const locality='Ward 01 · Town Centre';
 d.jobApplications??=privateSpace?[]:[{id:'APP-101',jobId:'JOB-101',residentId:'RES-000137',title:samples[0][0],locality,status:'Shortlisted',date:'2026-12-22',skills:'Customer support',experience:'Volunteer centre reception',description:'Interested in supporting community enquiries.',note:'The office will confirm an interview time.',owner:'Case Officer'}];
 d.workProfiles??=privateSpace?[]:[{id:'WORK-RES-000137',residentId:'RES-000137',locality,date:'2026-12-22',kind:'Seeking work',title:'Service desk assistant',sector:'Education',experience:'Volunteer centre reception',skills:'Customer support and basic record keeping',skillTags:['Customer support'],seeking:true,consent:true}];
 d.donorRecords??=privateSpace?[]:[
  {id:'DON-RES-000137',residentId:'RES-000137',locality,group:'O+',status:'Available',channel:'In-app',consent:true,date:'2026-12-22'},
  {id:'DON-RES-000138',residentId:'RES-000138',locality,group:'A+',status:'Available',channel:'SMS',consent:true,date:'2026-12-22'}
 ];
 d.bloodRequests??=privateSpace?[]:[{id:'BLOOD-101',residentId:'RES-000139',locality,facility:'Demo community hospital',group:'O+',needed:'2026-12-29',date:'2026-12-23',status:'Coordinating',owner:'Case Officer',consent:true,description:'Office to confirm the contact window with the facility.'}];
 return d;
}

result = {demoStaff,donorGroups,aidStates,jobsStates,applicationStates,workKinds,types,layerCommunity};
ready = true;
return result;
};
})();
portableModules["task-editor.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const escape=(s)=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function inline(text){
 const re=/\[([^\]\n]+)\]\((https?:\/\/[^\s()<>]+)\)|`([^`\n]+)`|\*\*([^*\n]+)\*\*|\*([^*\n]+)\*/g;
 let out='',from=0;
 for(const m of text.matchAll(re)){
  out+=escape(text.slice(from,m.index));
  if(m[1])out+='<a href="'+escape(m[2])+'" target="_blank" rel="noopener noreferrer">'+escape(m[1])+'</a>';
  else if(m[3])out+='<code>'+escape(m[3])+'</code>';
  else if(m[4])out+='<strong>'+escape(m[4])+'</strong>';
  else out+='<em>'+escape(m[5])+'</em>';
  from=m.index+m[0].length;
 }
 return out+escape(text.slice(from));
}
function taskMarkup(value){
 const lines=String(value||'').split(/\r?\n/);
 let out='',kind='';
 const end=()=>{if(kind){out+='</'+kind+'>';kind='';}};
 for(const raw of lines){
  const line=raw.trim();
  const li=line.match(/^([-*]|\d+\.)\s+(.*)$/);
  if(li){
   const next=li[1].length===1?'ul':'ol';
   if(next!==kind){end();kind=next;out+='<'+kind+'>';}
   const check=li[2].match(/^\[([xX ])\]\s+(.*)$/);
   out+='<li>'+(check?(check[1]===' '?'☐ ':'☑ ')+inline(check[2]):inline(li[2]))+'</li>';
  }else{
   end();
   const head=line.match(/^#{1,4}\s+(.*)$/);
   if(head)out+='<h3>'+inline(head[1])+'</h3>';
   else if(line)out+='<p>'+inline(line)+'</p>';
  }
 }
 end();
 return out||'<p>—</p>';
}
const editorActions={
 heading:['## ','','Section heading'],
 bold:['**','**','Important text'],
 italic:['*','*','Text'],
 bullet:['- ','','List item'],
 number:['1. ','','Step'],
 check:['- [ ] ','','Action item'],
 link:['[','](https://example.org)','Reference'],
 code:['`','`','Reference']
};

result = {taskMarkup,editorActions};
ready = true;
return result;
};
})();
portableModules["media-help.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const faqApps=['command','office','field','citizen','public','admin'];
const faqCategories=['Getting started','Account and access','Citizen services','Reports','Troubleshooting'];
const initialFaqs=[
 {id:'FAQ-001',question:'How do I open a sample workspace?',answer:'Choose Use sample sign-in, then select your role and constituency. Use the same browser and constituency to follow records across the demo applications.',category:'Getting started',apps:['command','office','field','citizen','admin'],language:'en',status:'Published'},
 {id:'FAQ-002',question:'How do I track a request?',answer:'Open Requests, enter your request reference and select the matching record. The timeline shows acknowledgements and updates from the office.',category:'Citizen services',apps:['citizen','public','office','field'],language:'en',status:'Published'},
 {id:'FAQ-003',question:'Who can view records from my office?',answer:'Private workspaces check membership and role permissions on each request. Ask your office workspace owner to grant the appropriate role.',category:'Account and access',apps:['command','office','admin'],language:'en',status:'Published'},
 {id:'FAQ-004',question:'Where can I find programme photos and outcomes?',answer:'Open Programmes and choose a completed programme. Published recaps display attendance, outcomes and any supporting media.',category:'Citizen services',apps:['citizen','public','office','command'],language:'en',status:'Published'}
];
const mlaSteps=['Office and geography','Owner and team','Services and languages','Review and create'];
const supportedModules=['Citizen records','Requests','Scheme assistance','Development works','Programmes','Notifications','Reports'];
const teamPresets=['Representative','Case officer','Data steward'];
const languageKeys=['en','hi','mr','kok','kn','tcy'];
function youtubeId(value){
 const clean=String(value||'').trim();
 if(!clean)return '';
 if(/^[A-Za-z0-9_-]{11}$/.test(clean))return clean;
 let u;
 try{u=new URL(clean);}catch{return null;}
 if(u.protocol!=='https:'||u.username||u.password||u.port)return null;
 let id='';
 if(u.hostname==='youtu.be')id=u.pathname.split('/')[1];
 else if(['youtube.com','www.youtube.com','m.youtube.com','www.youtube-nocookie.com'].includes(u.hostname)){
  if(u.pathname==='/watch')id=u.searchParams.get('v');
  else if(/^\/(embed|shorts|live)\//.test(u.pathname))id=u.pathname.split('/')[2];
 }
 return /^[A-Za-z0-9_-]{11}$/.test(id||'')?id:null;
}

result = {faqApps,faqCategories,initialFaqs,mlaSteps,supportedModules,teamPresets,languageKeys,youtubeId};
ready = true;
return result;
};
})();
portableModules["citizen-profile.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const genders=['Woman','Man','Non-binary','Self-described','Prefer not to say'];
const bloodGroups=['Not recorded','A+','A−','B+','B−','AB+','AB−','O+','O−'];
const idStatus=['Not checked','Document checked','Needs review'];
const familyRelations={
 'Partner / spouse':'Partner / spouse','Parent':'Child','Child':'Parent','Sibling':'Sibling','Grandparent':'Grandchild','Grandchild':'Grandparent','Guardian':'Dependent','Dependent':'Guardian','Other relative':'Other relative'
};
const maskEpic=(v)=>v?v.slice(0,3)+'••••'+v.slice(-3):'—';
const maskAadhaar=(v)=>v?'•••• •••• '+v:'—';
function completedAge(dob,on){
 if(!dob||!on||dob>on)return null;
 const years=Number(on.slice(0,4))-Number(dob.slice(0,4))-(on.slice(5)<dob.slice(5)?1:0);
 return Number.isFinite(years)?years:null;
}
const ageBand=(n)=>n==null?'Not provided':n<18?'0–17':n<30?'18–29':n<45?'30–44':n<60?'45–59':'60+';
const profileFields=['gender','genderNote','dob','anniversary','bloodGroup','address','pin','mobile','email','emergencyName','emergencyPhone','accessibility','epic','aadhaarLast4','identityStatus'];
async function fitPhoto(file,maxEdge=240){
 if(!file?.size)return '';
 if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>5*1024*1024)throw Error('Choose a JPG, PNG or WebP portrait up to 5 MB.');
 let bitmap;
 try{bitmap=await createImageBitmap(file);}
 catch{throw Error('The selected portrait could not be opened.');}
 try{
  const scale=Math.min(1,maxEdge/Math.max(bitmap.width,bitmap.height));
  const canvas=document.createElement('canvas');
  canvas.width=Math.max(1,Math.round(bitmap.width*scale));canvas.height=Math.max(1,Math.round(bitmap.height*scale));
  const ctx=canvas.getContext('2d');
  ctx.fillStyle='#fff';ctx.fillRect(0,0,canvas.width,canvas.height);
  ctx.drawImage(bitmap,0,0,canvas.width,canvas.height);
  const result=canvas.toDataURL('image/jpeg',.77);
  if(result.length>76000)throw Error('The resized portrait is still too large. Choose a simpler portrait.');
  return result;
 }finally{bitmap.close();}
}

result = {genders,bloodGroups,idStatus,familyRelations,maskEpic,maskAadhaar,completedAge,ageBand,profileFields,fitPhoto};
ready = true;
return result;
};
})();
portableModules["data.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const apps = {
 command:{name:'Representative Command Centre',type:'Leadership web',icon:'chart',description:'Review service performance, development works, welfare outcomes and escalations.',nav:['home','cases','assistance','projects','work-updates','programmes','geography','population','notifications','impact','reports','roadmap','assistant']},
 office:{name:'Constituency Office Portal',type:'Operations web',icon:'office',description:'Manage cases, records, source feeds, office work and public communications.',nav:['home','cases','assistance','imports','geography','population','people','households','directory','projects','work-updates','programmes','schemes','appointments','tasks','documents','outreach','delivery','notifications','blood','jobs','work-profile','organisation','staff','masters','impact','reports','access','assistant']},
 field:{name:'Field Coordinator App',type:'Staff mobile',icon:'pin',description:'Work through assigned visits, record evidence and send updates to the office.',nav:['home','tasks','cases','visits','projects','work-updates','geography','reports'],mobile:true},
 citizen:{name:'Citizen App',type:'Resident mobile',icon:'people',description:'Raise a request, follow its progress, book an appointment and find local services.',nav:['home','cases','appointments','programmes','services','work-updates','projects','households','notifications','blood','jobs','work-profile','reports'],mobile:true},
 public:{name:'Public Website',type:'Public web',icon:'globe',description:'Find public notices, welfare schemes, local works and access constituent services.',nav:['home','cases','projects','work-updates','programmes','services','jobs','notifications','reports','contact']},
 admin:{name:'Platform Administration',type:'Platform web',icon:'shield',description:'Review tenant settings, role scopes, connector status and the demo audit trail.',nav:['home','tenants','mla','access','imports','audit','reports']}
};
const modules = {
 home:['Overview','home','Use the shortcuts to open the workflows relevant to your current role.'],
 cases:['Requests','speech','Open a request to see its acknowledgement, assignment and public updates. Office staff can refer it to a department or record a resolution.'],
 imports:['Data feeds','database','Stage an Excel, CSV or PDF batch or run a simulated API sync. Review source, scope, duplicates and exceptions before approving.'],
 directory:['Local facilities & institutions','landmark','Register public facilities, institutions, custodians and local service points. Use Geography & booths for boundaries and polling references.'],
 'work-updates':['Work updates','clock','See inspection records, milestones, office verification and published ward notices.'],
 projects:['Development works','building','Review the location, owner, milestone and progress of each work. The map is schematic and links to sample works.'],
 programmes:['Programmes','trophy','Find scheduled and completed initiatives across health, education, livelihoods and community welfare.'],
 schemes:['Welfare schemes','casecheck','Review sample eligibility, referral information and documents for local assistance.'],
 services:['Services','heart','Browse schemes and service updates. Contact the constituency office if you need help choosing a service.'],
 appointments:['Appointments','calendar','Book a consultation or Janata Darbar slot. Office staff can confirm, reschedule or complete an appointment.'],
 tasks:['Team tasks','task','Use assignments, owners and deadlines to coordinate follow-up with field and office staff.'],
 visits:['Field visits','pin','Log observations, verification outcomes and evidence for the office to review.'],
 documents:['Correspondence','archive','Track letters, departmental references and supporting document names inside the demo.'],
 outreach:['Communications','send','Compose a public-service notice, review opted-in recipients by channel, then simulate approval and delivery.'],
 population:['Population explorer','users','Use ward profiles, polling-part totals, and paged fictional resident records to demonstrate planning coverage.'],
 households:['Households','family','Use the household register to review consent-based family and shared-residence associations.'],
 notifications:['Notifications','bell','View the latest eligible notice from the MLA or councillor office. Staff can schedule and repeat service notices.'],
 geography:['Geography & booths','compass','Browse state, district, assembly constituency, local body, ward and polling-part references. Verify the cross-reference for operational use.'],
 people:['Citizen register','people','Search by resident reference, household, ward, language or polling part. Household links use their own consent review.'],
 assistance:['Scheme assistance','heart','Screen citizen referrals and follow applications from document verification through benefit receipt.'],
 organisation:['Office & party teams','share','Maintain team structures, responsible roles and approval references. Party administrators have a dedicated administration register.'],
 delivery:['Delivery simulator','sync','Preview message delivery and failure for WhatsApp, SMS, email and in-app notifications using sample recipients.'],
 impact:['Service impact','footprint','Count distinct residents assisted, confirmed beneficiaries and timely request resolution.'],
 staff:['User master','staff','Select an active workspace user when assigning cases or tasks.'],
 masters:['Master registers','settings','Manage field choices used throughout the workspace.'],
 blood:['Blood donation assistance','blood','Register, pause or withdraw as a donor. Submit or track an assistance request through the office.'],
 jobs:['Job portal','briefcase','Browse office-announced jobs, submit an application and follow its status.'],
 'work-profile':['Work and business profile','badge','Record occupation, business activity, experience and skills. Residents can update their own demo profile.'],
 faq:['FAQs','info','Search published answers for this application. Platform administrators manage language, audience and publication.'],
 mla:['MLA setup','office','Use the guided steps to configure constituency geography, account ownership, staff access and enabled modules.'],
 reports:['Reports','table','Review constituency indicators and export the active demo report as CSV.'],
 roadmap:['Development plan','map','Follow the five-year implementation plan and the longer-term development horizon.'],
 assistant:['Office assistant','spark','Generate sample summaries or correspondence using local demo records. Staff review and approve any draft.'],
 contact:['Contact','office','Find sample office hours and public ways to get assistance.'],
 tenants:['Workspaces','portfolio','Review role configuration and scope for elected representatives, former officeholders and aspiring teams.'],
 access:['Roles & access','shield','Review sample access grants. Role views demonstrate workflow permissions in this browser demo.'],
 audit:['Audit history','history','See source approvals, request activity and communication actions generated in this browser.']
};
const localities=['Town Centre','Riverside','Market Quarter','Hill View','Temple Road','Old Ferry','School Quarter','Lakeside','Palm Grove','Sankhali East','Garden Colony','Ward Bazaar','Station Road','Industrial Link','North Bank','Ponda Road','Canal View','Sports Grounds','Forest Edge','College Heights','Lower Riverside','Heritage Lane','Bridge Quarter','South Bank','Green Meadows','New Settlement','Community Grounds','Bicholim Link','Waterworks','Sunset Ridge'].map((name,i)=>'Ward '+String(i+1).padStart(2,'0')+' · '+name);
const categories=['Roads & drainage','Water supply','Street lighting','Welfare assistance','General enquiry','Public health'];
const channels=['Email','SMS','WhatsApp'];
const sources={
 Census:{details:'Population and household tables by census year and geography.',authority:'Office of the Registrar General & Census Commissioner',url:'https://censusindia.gov.in/census.website/data/census-tables',mode:'Scheduled dataset check',value:'Households and population by geography'},
 'Electoral roll':{details:'Assembly constituency, roll revision and polling part.',authority:'Election Commission of India',url:'https://voters.eci.gov.in/',mode:'Scheduled version check',value:'Polling part totals and version'},
 Birth:{details:'Local registrar adds or corrects a registration event.',authority:'Civil Registration System / local registrar',url:'https://www.censusindia.gov.in/census.website/en/node/180',mode:'Webhook or incremental polling',value:'Intake review for a linked local register entry'},
 Death:{details:'Local registrar adds or corrects a death registration event.',authority:'Civil Registration System / local registrar',url:'https://www.censusindia.gov.in/census.website/en/node/180',mode:'Webhook or incremental polling',value:'Review a linked demo record status and suppress eligible service outreach'}
};
const fixtures={
 projects:[
 ['Lane resurfacing near the market','Public Works liaison',66,'In progress','Surface preparation completed. Drainage checks are due before resurfacing.'],
 ['Riverside stormwater improvements','Municipal Engineering',38,'In progress','Survey complete. Review the proposed outfall with the department.'],
 ['LED street lighting renewal','Electricity liaison',92,'Verification','Installation completed on main lanes. Verification is pending on two stretches.'],
 ['Access improvements at ward office','Municipal Engineering',100,'Completed','Entry ramp and handrail completed and checked.']
 ],
 programmes:[
 ['Community health screening','Health & medical','Scheduled','Routine screening and wellness referrals at the community hall.'],
 ['Digital skills for young adults','Education & skill development','Open','Register interest for the introductory batch.'],
 ['Self-help group enterprise clinic','Women & livelihoods','Open','Training and referrals for neighbourhood groups.'],
 ['Neighbourhood sports and culture day','Youth, sports & culture','Scheduled','Sign-ups for youth sports and local arts.'],
 ['Ward clean-up and composting','Environment & sustainability','Completed','Track participating households and collection points.'],
 ['Senior citizen support desk','Senior citizen & inclusive welfare','Open','Assistance with scheme information and referrals.']
 ],
 schemes:[
 ['Senior citizen assistance','Social welfare','Published','For older residents seeking support. Bring age and residence documents to the helpdesk.'],
 ['Student skills and placement guidance','Education','Published','For students and job seekers. Bring education records if available.'],
 ['Disability support referrals','Inclusive welfare','Published','Speak to the service desk about eligibility, documents and accessible appointment options.']
 ],
 directory:[
 ['Ward 01 municipal office','Institution','Active','Public service counter and local administration.'],
 ['Town Centre community hall','Public asset','Active','Venue for meetings and health programmes.'],
 ['Demo Household H-014','Household','Active','Synthetic household file available for service follow-up.'],
 ['Demo resident R-002','Service register','Active','Synthetic register entry for the death update demonstration.'],
 ['Water kiosk near park','Public asset','Active','Community water point and inspection contact.']
 ],
 appointments:[
 ['Janata Darbar consultation','Front desk','Confirmed','Bring the relevant request reference and any supporting papers.'],
 ['Water supply follow-up','Constituency office','Requested','Discuss the current status of a departmental referral.']
 ],
 tasks:[
 ['Verify drainage near the market','Field Coordinator','Assigned','Check the blocked drain section and submit observations.'],
 ['Compile welfare attendance figures','Programme Officer','In progress','Confirm attendance totals against the programme register.'],
 ['Review escalation with municipal team','Office Manager','Assigned','Check the department reference and follow-up date.']
 ],
 visits:[
 ['Market drainage inspection','Field Coordinator','Scheduled','Visit the marked location and record the observed condition.'],
 ['Town Centre lighting inspection','Field Coordinator','Submitted','Equipment checked and uploaded for office review.']
 ],
 documents:[
 ['Municipal drainage referral','Office Manager','Filed','Ref DEMO-MC-108. Departmental acknowledgement received.'],
 ['Programme venue confirmation','Programme Officer','Draft','Confirm the community hall booking before issue.']
 ],
 tenants:[
 ['Demo Constituency Office','Elected MLA team','Enabled','Constituency-scale office, command centre and public service workflows.'],
 ['Demo Municipal Ward Desk','Councillor team','Enabled','Ward-scoped query resolution and public information.'],
 ['Demo Civic Team','Former representative team','Limited','Public information and independently collected service requests.'],
 ['Demo Community Helpdesk','Aspiring representative team','Limited','Public information and independently collected service requests.']
 ],
 access:[
 ['Representative','Demo Constituency Office','Enabled','Read summary views and service escalations across the constituency.'],
 ['Case Officer','Demo Constituency Office','Enabled','Manage assigned queues, public updates and resolution.'],
 ['Data Steward','Demo Constituency Office','Enabled','Review ingestion and exceptions for assigned geography.'],
 ['Field Coordinator','Demo Constituency Office','Enabled','Open assigned tasks and submit verification evidence.'],
 ['Platform Administrator','All demo workspaces','Enabled','Manage role grants and inspect audit activity.']
 ]
};
const statuses={
 projects:['Planned','In progress','Verification','Completed'],programmes:['Draft','Scheduled','Open','Completed'],schemes:['Draft','Published','Archived'],directory:['Active','Pending verification','Inactive','Deceased'],appointments:['Requested','Confirmed','Rescheduled','Completed','Cancelled'],tasks:['Assigned','In progress','Completed'],visits:['Scheduled','Submitted','Verified'],documents:['Draft','Filed','Issued'],tenants:['Enabled','Limited','Disabled'],access:['Enabled','Limited','Disabled']
};
const labels={projects:'work',programmes:'programme',schemes:'scheme',directory:'record',appointments:'appointment',tasks:'task',visits:'visit',documents:'document',tenants:'workspace',access:'role grant'};
const owners={projects:'Owning department',programmes:'Programme area',schemes:'Service category',directory:'Record type',appointments:'Meeting or department',tasks:'Assigned to',visits:'Assigned to',documents:'Owner',tenants:'Team type',access:'Workspace'};
const rows=Object.fromEntries(Object.entries(fixtures).map(([key,values])=>[key,values.map(([title,owner,status,description,notes],i)=>({id:key.slice(0,3).toUpperCase()+'-'+String(101+i),title,owner,status,locality:localities[i%4],description:key==='projects'?notes:description,progress:key==='projects'?status:0, ...(key==='projects'?{status:description}:{}),date:'2026-12-'+String(27+i%4),actor:i===0?'citizen':'staff'}))]));
const seed={
 ...rows,
 cases:[
 {id:'JC-1042',title:'Blocked stormwater drain near the market',category:categories[0],locality:localities[2],description:'Water accumulates near the market entrance after heavy rain.',status:'Assigned',priority:'High',assignee:'Field Coordinator',department:'Municipal Engineering',due:'2026-12-30',actor:'citizen',log:[{text:'Request received and acknowledgement issued.',visibility:'Public',date:'2026-12-24T11:20:00+05:30'},{text:'Field verification scheduled for the market entrance.',visibility:'Public',date:'2026-12-25T09:10:00+05:30'}]},
 {id:'JC-1041',title:'Water pressure drops in the afternoon',category:categories[1],locality:localities[1],description:'Low pressure in the public supply after 2 pm.',status:'Referred',priority:'High',assignee:'Case Officer',department:'Water Supply',due:'2026-12-28',actor:'staff',log:[{text:'Referred to the Water Supply department. Ref DEMO-WS-06.',visibility:'Public',date:'2026-12-25T10:00:00+05:30'}]},
 {id:'JC-1040',title:'Faulty lighting near community hall',category:categories[2],locality:localities[0],description:'One streetlight by the entrance needs inspection.',status:'Resolved',priority:'Normal',assignee:'Case Officer',department:'Electricity liaison',due:'2026-12-27',actor:'citizen',resolution:'Light replaced and verified by the field team.',log:[{text:'Streetlight replaced and verified.',visibility:'Public',date:'2026-12-24T16:05:00+05:30'}]},
 {id:'JC-1039',title:'Question about senior citizen assistance',category:categories[3],locality:localities[3],description:'A resident needs help understanding the document checklist.',status:'Acknowledged',priority:'Normal',assignee:'Case Officer',department:'Welfare desk',due:'2026-12-31',actor:'staff',log:[{text:'Request received and acknowledgement issued.',visibility:'Public',date:'2026-12-25T11:00:00+05:30'}]}
 ],
 campaigns:[
 {id:'MSG-101',title:'Janata Darbar schedule update',channels:['SMS','WhatsApp'],audience:'All demo wards',language:'English',message:'The constituency helpdesk will hold Janata Darbar at the community hall on Saturday. Book through the Citizen App.',status:'Simulated delivery',date:'2026-12-24',counts:{SMS:{eligible:4,optouts:2,sent:3,failed:1},WhatsApp:{eligible:4,optouts:2,sent:3,failed:1}}},
 {id:'MSG-102',title:'Community health screening reminder',channels:['Email'],audience:localities[0],language:'English',message:'Visit the community hall for routine screening. Please bring any previous reports.',status:'Draft',date:'2026-12-29'}
 ],
 contacts:[
 {id:'R-001',ward:localities[0],opt:['Email','SMS','WhatsApp']},{id:'R-002',ward:localities[0],opt:['SMS','WhatsApp']},
 {id:'R-003',ward:localities[1],opt:['Email','WhatsApp']},{id:'R-004',ward:localities[2],opt:['SMS']},
 {id:'R-005',ward:localities[2],opt:[]},{id:'R-006',ward:localities[3],opt:['Email','SMS','WhatsApp']}
 ],
 batches:[{id:'IMP-101',title:'Demo population and household release',feed:'Census',locality:'All demo wards',version:'2011 DEMO',method:'Sample fixture',status:'Approved',date:'2026-12-20',rows:[{ref:'GEO-DEMO-001',value:'Population 4,260; households 1,082'}],changes:[{ref:'GEO-DEMO-001',value:'Population 4,260; households 1,082',kind:'New'}]}],
 audit:[{title:'Sample Census batch approved',detail:'IMP-101 · 2011 DEMO',date:'2026-12-20T10:00:00+05:30'}],
 scenarios:'Elected MLA team',
 connections:{},
 preferences:{Email:true,SMS:true,WhatsApp:true},
 };

result = {apps,modules,localities,categories,channels,sources,statuses,labels,owners,seed};
ready = true;
return result;
};
})();
portableModules["constituency.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const {seed, localities, categories, statuses} = portableModules["data.js"]();

const number=(value)=>new Intl.NumberFormat('en-IN').format(value);
const totalPopulation=150000;
const briefingDate='2026-12-26';
const date=(n)=>new Date(Date.UTC(2024,0,1+n%1091)).toISOString().slice(0,10);
const recent=(n)=>date(1090-n%1091);
const wardFor=(i)=>localities[(i*13+Math.floor(i/30))%localities.length];
const wards=localities.map((name,i)=>{
 const spread=160+((i%15)*28);
 const population=5000+(i<15?-spread:spread);
 const households=population/4;
 const electors=Math.round(population*(.712+(i%8)*.011));
 return {id:'W-'+String(i+1).padStart(2,'0'),name,zone:['North','Central','South'][Math.floor(i/10)],population,households,electors,parts:4};
});
const pollingParts=wards.flatMap((w,i)=>Array.from({length:w.parts},(_,j)=>({
 id:'PART-'+String(i*4+j+1).padStart(3,'0'),ward:w.name,
 title:['Community Hall','Primary School','Ward Service Centre','Public Library'][j],
 electors:Math.floor(w.electors/4)+(j<w.electors%4?1:0),revision:'Demo roll · Dec 2026'
})));
const totalHouseholds=wards.reduce((sum,w)=>sum+w.households,0);
const totalElectors=wards.reduce((sum,w)=>sum+w.electors,0);
const prefixes=[0,...wards.map(w=>w.population)].reduce((a,n,i)=>(a.push(n+(a[i-1]||0)),a),[]);
function residents(locality='',query=''){
 const q=query.trim().toLowerCase();
 const wardIndex=wards.findIndex(w=>w.name===locality);
 const start=wardIndex>=0?prefixes[wardIndex]+1:1;
 const end=wardIndex>=0?prefixes[wardIndex+1]:totalPopulation;
 const match=q.match(/^(?:res[- ]*)?(\d+)$/);
 if(match&&q.length>=6){
  const n=Number(match[1]);
  return n>=start&&n<=end?[n]:[];
 }
 const household=q.match(/^h-(\d{2})-(\d{1,4})$/);
 if(household){
  const ward=Number(household[1])-1, base=prefixes[ward]+(Number(household[2])-1)*4+1;
  return ward>=0&&ward<wards.length&&base>prefixes[ward]&&base<=prefixes[ward+1]&&base>=start&&base<=end?[base,base+1,base+2,base+3]:[];
 }
 const nums=[];
 for(let i=start;i<=end;i++)if(!q||('res-'+String(i).padStart(6,'0')).includes(q)||('demo resident '+number(i)).includes(q))nums.push(i);
 return nums;
}
function resident(i){
 if(!Number.isInteger(i)||i<1||i>totalPopulation)return null;
 const ward=prefixes.findIndex(n=>n>=i)-1;
 const w=wards[ward];
 const local=i-prefixes[ward]-1;
 const household='H-'+String(ward+1).padStart(2,'0')+'-'+String(Math.floor(local/4)+1).padStart(4,'0');
 const slot=local%4, family=Math.floor((i-1)/4);
 const firstNames=[['Anil','Rohan','Prakash','Kiran','Sameer','Amit'],['Meera','Riya','Anita','Neha','Sonia','Priya'],['Ishaan','Aarav','Vivek','Neil','Mihir','Ravi'],['Diya','Ira','Anaya','Maya','Sia','Asha']];
 const surnames=['Naik','Fernandes','Sawant','D’Souza','Gaonkar','Pereira','Shirodkar','Cardozo','Prabhu','Furtado'];
 const younger=32+family%36;
 const ages=[34+family%37,younger,Math.min(8+family%22,younger-18),Math.min(5+family%21,younger-20)];
 const n=ages[slot],band=n<18?'0–17':n<30?'18–29':n<45?'30–44':n<60?'45–59':'60+';
 const dob=(2026-n)+'-'+String(1+(i%12)).padStart(2,'0')+'-'+String(1+(i%24)).padStart(2,'0');
 const name=firstNames[slot][family%6]+' '+surnames[family%10];
 return {id:'RES-'+String(i).padStart(6,'0'),title:name,locality:w.name,zone:w.zone,household,age:band,dob,gender:slot%2?'Woman':'Man',familySlot:slot,status:'Synthetic'};

}
const departments=['Municipal Engineering','Water Supply','Electricity liaison','Welfare desk','Constituency office','Public Health'];
const caseTopics=[
 ['Drain cover requires replacement','Standing water near junction','Pothole reported at bus stop','Footpath repair requested'],
 ['Low pressure after 2 pm','Intermittent water supply','Leak at distribution point','Public tap access request'],
 ['Streetlight not working','Lighting request near crossing','Cables require inspection','Lighting timer follow-up'],
 ['Senior assistance document query','Livelihood support referral','Scholarship guidance request','Accessibility support enquiry'],
 ['Follow-up on previous application','Janata Darbar enquiry','Service timeline clarification','Request for office guidance'],
 ['Community screening enquiry','Waste collection concern','Sanitation inspection request','Mosquito control visit requested']
];
const workTitles=['Stormwater line upgrade','Internal road resurfacing','Footpath and ramp works','Community hall refurbishment','Streetlight installation','Water distribution extension','Bus shelter improvements','Public toilet rehabilitation','Playground improvements','Waste collection point renewal','Health centre accessibility','Public garden lighting'];
const officeOwners=['Office Manager','Field Coordinator','Programme Officer','Case Officer'];
const waves={
 projects:[126,workTitles,departments],
 programmes:[144,['Health screening camp','Digital skills clinic','Scholarship guidance session','Women’s enterprise workshop','Sports and cultural day','Neighbourhood composting drive','Senior assistance desk','Inclusive services clinic'],['Health & medical','Education & skill development','Education & skill development','Women & livelihoods','Youth, sports & culture','Environment & sustainability','Senior citizen & inclusive welfare','Senior citizen & inclusive welfare']],
 schemes:[27,['Senior assistance','Student skills guidance','Disability support','Health referral support','Livelihood training','Community enterprise support','Scholarship assistance','Accessible appointment support','Youth skills placement'],['Social welfare','Education','Inclusive welfare']],
 directory:[360,['Ward service counter','Community hall','Primary school liaison','Bus shelter','Water collection point','Public library','Waste sorting centre','Health outreach post','Local household service file','Accessible public facility','Community learning room','Sports facility'],['Institution','Public asset','Institution','Public asset','Public asset','Institution','Public asset','Institution','Household','Public asset','Institution','Public asset']],
 appointments:[414,['Janata Darbar consultation','Welfare documents review','Development follow-up','Water supply consultation','Citizen assistance appointment','Field coordinator call'],['Janata Darbar','Office consultation','Department follow-up']],
 tasks:[510,['Verify local issue','Confirm attendance totals','Review department escalation','Check works milestone','Prepare follow-up communication','Validate source fields','Confirm programme venue','Review office correspondence'],officeOwners],
 visits:[680,['Site condition verification','Streetlight follow-up','Works progress inspection','Welfare outreach visit','Drainage inspection','Water supply verification'],['Field Coordinator']],
 documents:[264,['Department referral letter','Work inspection memo','Programme venue confirmation','Service escalation note','Meeting minutes','Public notice approval','Welfare follow-up letter'],officeOwners],
};
const activityStates=['Acknowledged','Assigned','In progress','Referred','Awaiting citizen','Resolved','Closed','Reopened'];
const sampleBatches=[
 ['Census','Scheduled pull','Approved'],['Electoral roll','XLSX upload','Approved'],
 ['Birth','New registration webhook','Review'],['Death','Incremental polling','Review'],
 ['Census','CSV upload','Approved'],['Electoral roll','PDF upload','Needs mapping']
];
const auditEvents=['Request acknowledged','Field verification submitted','Work milestone updated','Programme attendance recorded','Source batch approved','Notice approved','Access grant reviewed','Department referral added'];
const demo=structuredClone(seed);
const add=(key,rows)=>demo[key].push(...rows);

add('cases',Array.from({length:3840},(_,i)=>{
 const category=(i*11+Math.floor(i/7))%categories.length;
 const locality=wardFor(i);
 const phase=(i*19+Math.floor(i/8))%100;
 const rank=phase<59?(phase%2?5:6):phase<72?2:phase<80?1:phase<86?3:phase<90?4:phase<94?0:7;
 const status=activityStates[rank],done=rank===5||rank===6;
 const assignee=rank===0?'Unassigned':i%5===0?'Field Coordinator':officeOwners[i%officeOwners.length];
 const title=caseTopics[category][(i+Math.floor(i/11))%4];
 const age=done?(i*17)%1091:i%5===0?24+(i*11)%55:(i*11)%20;
 const day=recent(age);
 const endDay=(offset)=>new Date(Date.parse(day)+offset*86400000).toISOString().slice(0,10);
 const due=endDay(7+i%20);
 const resolvedAt=done?endDay(Math.min(age,2+i%10)):'';
 const log=[{text:'Request received and acknowledgement issued.',visibility:'Public',date:day+'T09:20:00+05:30'}];
 if(rank)log.push({text:done?'Department checked the reported issue and completed the follow-up.':'Case routed for follow-up with '+departments[category]+'.',visibility:'Public',date:(resolvedAt||day)+'T13:10:00+05:30'});
 return {id:'JC-'+String(2000+i),title,locality,category:categories[category],status,priority:i%23===0?'Urgent':i%5===0?'High':'Normal',assignee,department:departments[category],due,date:day,resolvedAt,actor:i%173===0?'citizen':'staff',intake:['Web portal','Citizen app','Walk-in','Helpdesk phone','Field referral'][i%5],landmark:['Service road','Community hall','Ward entrance','Main junction'][i%4],description:title+' in '+locality.split(' · ')[1]+'. The helpdesk logged the location and routed the request to the service desk.',resolution:done?'Department completed the action and recorded its field confirmation.':'',log};
}));

for(const [key,[count,titles,assignees]] of Object.entries(waves)){
 const rows=Array.from({length:count},(_,i)=>{
  const index=(i+Math.floor(i/30))%titles.length;
  const locality=wardFor(i),place=locality.split(' · ')[1],status=statuses[key][(i*7+Math.floor(i/6))%statuses[key].length];
  const progress=status==='Completed'?100:status==='Planned'?0:status==='Verification'?85+i%15:14+i%64;
  const owner=assignees[(key==='programmes'?index:i)%assignees.length];
  const title=titles[index];
  const base={id:key.slice(0,3).toUpperCase()+'-'+(400+i),title:key==='schemes'?title+' · '+['Application guidance','Eligibility desk','Document support'][Math.floor(i/9)]:title+' · '+place,owner,status,locality,
   description:title+' for '+place+'. The service desk maintains the current status and follow-up details.',date:recent((i*11)%1091),actor:key==='appointments'&&i%49===0?'citizen':'staff',progress:key==='projects'?progress:0,
   milestone:status,reference:'REF-'+String(400+i),priority:i%7===0?'High':'Normal'
  };
  if(key==='projects')Object.assign(base,{budget:450000+(i*97331)%24300000,spent:Math.round((450000+(i*97331)%24300000)*progress/115),funding:['Ward allocation','Constituency development','Department allocation'][i%3],contractor:'Demo works partner '+(i%12+1)});
  if(key==='programmes')Object.assign(base,{capacity:40+(i%14)*10,registrations:12+i%23,attendance:status==='Completed'?10+i%21:0,venue:'Community venue, '+place});
  if(key==='appointments')Object.assign(base,{time:['10:00','10:30','11:00','14:30','15:00'][i%5],duration:'30 minutes',venue:'Constituency service desk'});
  if(key==='visits')Object.assign(base,{related:'JC-'+(2000+i*5),checklist:'Location, issue, next action',outcome:status==='Verified'?'Evidence checked by office':'Review pending'});
  if(key==='documents')Object.assign(base,{classification:i%4===0?'Internal':'Public document',direction:i%3===0?'Received':'Issued'});
  if(key==='schemes')Object.assign(base,{eligibility:'Check residence and the programme’s qualification criteria at the helpdesk.',requirements:'Residence evidence, relevant service documents.',department:owner});
  return base;
 });
 add(key,rows);
}
add('contacts',Array.from({length:720},(_,i)=>({
 id:'SUB-'+String(i+100),ward:wardFor(i),opt:['Email','SMS','WhatsApp'].filter((_,j)=>(i+j*3)%7>1),inactive:i%59===0
})));
add('campaigns',Array.from({length:54},(_,i)=>{
 const status=['Draft','Approved','Simulated delivery'][i%3],ch=i%2?['SMS','WhatsApp']:['Email','SMS'];
 const audience=i%4?wardFor(i):'All demo wards';
 const inScope=demo.contacts.filter(c=>audience==='All demo wards'||c.ward===audience);
 const counts=Object.fromEntries(ch.map(channel=>{
  const eligible=inScope.filter(c=>!c.inactive&&c.opt.includes(channel)).length;
  const failed=eligible?Math.max(1,Math.floor(eligible*.04)):0;
  return [channel,{eligible,optouts:inScope.length-eligible,sent:eligible-failed,failed}];
 }));
 return {id:'MSG-'+(400+i),title:['Service desk appointments','Welfare document clinic','Public works maintenance','Programme registration','Water supply schedule','Community health reminder'][Math.floor(i/2)%6]+' · '+(audience.split(' · ')[1]||'All wards'),channels:ch,audience,language:'English',message:'This is a sample public-service notice. Contact the demo service desk for schedules and assistance.',date:recent(i*8),time:'10:30',status,...(status==='Simulated delivery'?{counts}:{})};
}));
add('batches',Array.from({length:42},(_,i)=>{
 const [feed,method,status]=sampleBatches[i%6];
 const w=wards[(i*7)%30];
 const rows=Array.from({length:4},(_,j)=>{
  if(feed==='Census')return {ref:w.id+'-GEO-'+(j+1),value:'Population '+w.population+'; households '+w.households};
  if(feed==='Electoral roll'){const p=pollingParts.filter(p=>p.ward===w.name)[j];return {ref:p.id,value:p.electors+' sample electors'};}
  return {ref:'REG-DEMO-'+(500+i*4+j),value:'Synthetic registrar event for '+w.name};
 });
 return {id:'IMP-'+(400+i),title:feed+' · '+w.name,version:'Demo release '+(i+21),method,feed,status,date:recent(i*7),locality:w.name,rows:status==='Needs mapping'?[]:rows,changes:status==='Needs mapping'?[]:rows.map((x,j)=>({...x,kind:j===3&&status==='Review'?'Exception':'New'}))};
}));
add('audit',Array.from({length:220},(_,i)=>({id:'AUD-'+(1000+i),title:auditEvents[i%auditEvents.length],detail:'Sample event · '+wardFor(i),date:recent(i*4)+'T12:30:00+05:30',locality:wardFor(i),actor:officeOwners[i%4]})));
const baseline=demo;

function openDemo(saved,legacy){
 const result=structuredClone(baseline);
 if(saved)for(const [key,change] of Object.entries(saved)){
  if(Array.isArray(result[key])&&Array.isArray(change)){
   const changes=new Map(change.map(x=>[identity(x),x]));
   result[key]=[...change.filter(x=>!result[key].some(y=>identity(x)===identity(y))),...result[key].map(x=>changes.get(identity(x))||x)];
  }else result[key]=change;
 }else if(legacy)for(const [key,value] of Object.entries(legacy)){
  if(Array.isArray(value)&&Array.isArray(result[key]))result[key]=[...value,...result[key].filter(x=>!value.some(y=>identity(x)===identity(y)))];
  else result[key]=value;
 }
 return result;
}
const identity=(r)=>r.id||r.date+'|'+r.title+'|'+r.detail;
const reference=new Map(Object.entries(baseline).map(([key,value])=>[key,Array.isArray(value)?new Map(value.map(x=>[identity(x),JSON.stringify(x)])):JSON.stringify(value)]));
function changesOnly(data){
 return Object.fromEntries(Object.entries(data).flatMap(([key,value])=>{
  if(Array.isArray(value)){const changed=value.filter(x=>reference.get(key)?.get(identity(x))!==JSON.stringify(x));return changed.length?[[key,changed]]:[];}
  return JSON.stringify(value)!==reference.get(key)?[[key,value]]:[];
 }));
}

result = {number,totalPopulation,briefingDate,wards,pollingParts,totalHouseholds,totalElectors,residents,resident,baseline,openDemo,changesOnly};
ready = true;
return result;
};
})();
portableModules["operations.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const {wards,pollingParts,resident} = portableModules["constituency.js"]();
const demoWorkspaces={
 sankhali:{id:'sankhali',name:'Sankhali Assembly Office',code:'GA-DEMO-17',district:'North Goa',assembly:'Sankhali (demo)',localBody:'Sankhali Municipal Council (demo)'},
 riverside:{id:'riverside',name:'Riverside Assembly Office',code:'GA-DEMO-29',district:'South Goa',assembly:'Riverside (fictional)',localBody:'Riverside Municipal Council (fictional)'}
};
const stages=['Identified','Eligibility review','Documents pending','Ready to submit','Submitted','Sanctioned','Benefit received','Ineligible','Closed'];
const schemeTypes={
 'Senior assistance':{band:['60+'],docs:'Age proof, residence proof, application and department acknowledgement'},
 'Student grant guidance':{band:['0–17','18–29'],docs:'Enrolment proof, residence proof, grant application'},
 'Disability service referral':{band:[],docs:'Applicable certificate, residence proof, referral acknowledgement'},
 'Livelihood support':{band:['18–29','30–44','45–59'],docs:'Occupation details, residence proof and programme application'}
};
const teamTypes=['Constituency office','Candidate service team','Field unit','Party administrative desk'];
const levels=['State','District','Assembly constituency','Local body','Ward','Booth'];
const teamRoles=['Office supervisor','Case coordinator','Scheme navigator','Field coordinator','Party administrator','Booth support volunteer'];
const officeActor=['Office supervisor','Scheme navigator','Case coordinator','Field coordinator'];
function personRef(input){
 const match=String(input||'').trim().toUpperCase().match(/^(?:RES[- ]*)?(\d{1,6})$/);
 return match?resident(Number(match[1])):null;
}
const partsByWard=Object.groupBy(pollingParts,p=>p.ward);
function demoCitizen(r){
 const n=Number(r.id.slice(4));
 const options=partsByWard[r.locality]||[];
 return {...r,epic:r.age==='0–17'?'':'DEMO-'+String(n).padStart(7,'0'),aadhaarLast4:n%3?String((n*7919)%10000).padStart(4,'0'):'',identityStatus:n%4===0?'Document checked':'Not checked',
 bloodGroup:['Not recorded','O+','A+','B+','AB+'][n%5],anniversary:r.familySlot<2?String(2015+Math.floor((n-1)/4)%10)+'-11-'+String(1+Math.floor((n-1)/4)%24).padStart(2,'0'):'',
 address:'Demo dwelling '+r.household+', '+r.locality.split(' · ')[1],booth:options[(n-1)%options.length]?.id,contact:'Consent required',language:['English','Konkani','Marathi','Hindi','Kannada','Tulu'][n%6],owner:'Ward service desk',status:'Active'};
}
function layerOps(d,{workspace='sankhali',privateSpace=false}={}){
 d.peopleRecords??=[];
 d.organisation??=privateSpace?[]:teamTypes.map((title,i)=>({id:'TEAM-'+(201+i),title,level:levels[i+1],locality:wards[i*3].name,owner:teamRoles[i],status:'Active',type:title,description:i===3?'Internal party administration, volunteer roles and general service coordination.':'Synthetic civic service team.',date:'2026-12-20'}));
 d.areaRecords??=[];
 d.assistance??=privateSpace?[]:Array.from({length:135},(_,i)=>{
  const p=demoCitizen(resident(1+((i*1193+(workspace==='riverside'?70083:0))%150000)));
  const group=Object.keys(schemeTypes)[i%4],status=stages[(i*11+Math.floor(i/9))%stages.length];
  const date='2026-12-'+String(1+(i%24)).padStart(2,'0');
  return {id:'AID-'+(i+300),title:group+' · '+p.id,residentId:p.id,locality:p.locality,booth:p.booth,scheme:group,date,status,owner:officeActor[i%4],reference:['Submitted','Sanctioned','Benefit received'].includes(status)?'DEMO-APP-'+(2000+i):'',consent:true,
   verified:['Ready to submit','Submitted','Sanctioned','Benefit received'].includes(status),benefitOn:status==='Benefit received'?date:'',channel:['Office desk','Field referral','Citizen request'][i%3],priority:i%9?'Normal':'High',description:'Synthetic programme referral and service follow-up.',timeline:[{text:'Sample '+status.toLowerCase()+' entry.',visibility:'Internal',date}]};
 });
 if(!privateSpace)d.projects.slice(0,10).forEach((r,i)=>{
  if(!r.updates&&!r.archived){
   const observedOn='2026-12-'+String(16+i);
   const progress=Number(r.progress)||0;
   r.updates=[{id:'PROGRESS-SAMPLE-'+i,observedOn,loggedAt:observedOn+'T09:30:00+05:30',progress,status:r.status,milestone:r.milestone||r.status,review:'Verified',risk:i%5===0?'Watch':'None',note:'Fictional field review confirmed the current stage.',publicMessage:'The ward office recorded '+progress+'% physical completion and will share the next milestone.'}];
  }
 });
 d.deliveryTests??=[];
 return d;
}
function serviceMetrics(d){
 const statuses=['Resolved','Closed'];
 const closed=d.cases.filter(x=>statuses.includes(x.status));
 const turnaround=closed.flatMap(x=>{
  const start=x.date||x.log?.[0]?.date, end=x.resolvedAt||x.log?.at(-1)?.date;
  const days=(Date.parse(end)-Date.parse(start))/86400000;
  return Number.isFinite(days)&&days>=0?[days]:[];
 }).sort((a,b)=>a-b);
 const delivered=d.assistance.filter(x=>x.status==='Benefit received');
 const assisted=new Set(d.assistance.filter(x=>!['Identified','Ineligible'].includes(x.status)).map(x=>x.residentId).filter(Boolean));
 const touched=new Set([...assisted,...closed.map(x=>x.residentId).filter(Boolean)]);
 const outcome=new Set(delivered.map(x=>x.residentId).filter(Boolean));
 return {caseCount:d.cases.length,resolved:closed.length,open:d.cases.length-closed.length,withinTarget:closed.filter(x=>x.resolvedAt&&x.due&&x.resolvedAt<=x.due).length,median:turnaround.length?((turnaround[Math.floor((turnaround.length-1)/2)]+turnaround[Math.ceil((turnaround.length-1)/2)])/2).toFixed(1):'—',
  residents:touched.size,applications:d.assistance.filter(x=>['Submitted','Sanctioned','Benefit received'].includes(x.status)).length,benefits:delivered.length,beneficiaries:outcome.size};
}

function publicProjectView(r){
 const release=r.updates?.find(x=>x.publicMessage);
 if(release)return {...r,progress:release.progress,status:release.status,milestone:release.milestone};
 return r.publicBaseline?{...r,...r.publicBaseline}:r;
}

result = {demoWorkspaces,stages,schemeTypes,teamTypes,levels,teamRoles,personRef,demoCitizen,layerOps,serviceMetrics,publicProjectView};
ready = true;
return result;
};
})();
portableModules["private-workspace.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const currentWorkspace=new URLSearchParams(location.search).get('workspace')||'';
const signInPath='/signin-with-chatgpt?return_to='+encodeURIComponent('/workspaces/');
const roleMap={owner:'supervisor',representative:'representative',officer:'case',steward:'steward',party:'party'};
async function workspaceApi(path='',method='GET',data){
 const r=await fetch('/api/workspaces'+path,{method,headers:data?{'Content-Type':'application/json'}:undefined,body:data?JSON.stringify(data):undefined,cache:'no-store'});
 const body=await r.json().catch(()=>({}));
 if(!r.ok)throw Object.assign(Error(body.error||'The workspace request could not be completed.'),{status:r.status});
 return body;
}

result = {currentWorkspace,signInPath,roleMap,workspaceApi};
ready = true;
return result;
};
})();
portableModules["locale-operations.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const operationsLanguage = `
Overview|अवलोकन|आढावा|आढावो|ಅವಲೋಕನ|ಒಟ್ಟು ನೋಟ
Scheme assistance|योजना सहायता|योजना मदत|येवजण आदार|ಯೋಜನೆ ಸಹಾಯ|ಯೋಜನೆದ ಸಹಾಯ
Geography & booths|भूगोल और मतदान केंद्र|भूगोल आणि मतदान केंद्रे|भूगोल आनी मतदान केंद्रां|ಭೌಗೋಳಿಕ ವಿಭಾಗಗಳು ಮತ್ತು ಮತಗಟ್ಟೆಗಳು|ಭೂಭಾಗ ಬೊಕ್ಕ ಮತಗಟ್ಟೆಲು
Service impact|सेवाओं का प्रभाव|सेवेचा परिणाम|सेवेचो परिणाम|ಸೇವೆಯ ಪರಿಣಾಮ|ಸೇವೆದ ಪರಿಣಾಮ
Citizen register|नागरिक रजिस्टर|नागरिक नोंदवही|नागरीक नोंदवही|ನಾಗರಿಕ ನೋಂದಣಿ|ನಾಗರಿಕೆರೆನ ದಾಖಲೆ
Delivery simulator|संदेश वितरण का परीक्षण|संदेश वितरण चाचणी|संदेश धाडपाची चाचणी|ಸಂದೇಶ ವಿತರಣೆಯ ಪರೀಕ್ಷೆ|ಸಂದೇಶ ಪಾಡುನ ಪರೀಕ್ಷೆ
Office & party teams|कार्यालय और दल की टीमें|कार्यालय आणि पक्ष पथके|कार्यालय आनी पक्ष पंगड|ಕಚೇರಿ ಮತ್ತು ಪಕ್ಷದ ತಂಡಗಳು|ಕಚೇರಿ ಬೊಕ್ಕ ಪಕ್ಷದ ತಂಡೊಲು
MLA setup|विधायक कार्यालय सेटअप|आमदार कार्यालय संरचना|आमदार कार्यालय मांडणी|ಶಾಸಕರ ಕಚೇರಿ ಸಿದ್ಧತೆ|ಶಾಸಕೆರೆನ ಕಚೇರಿ ಏರ್ಪಾಡು
Appointment coordinator|मुलाकात समन्वयक|भेट समन्वयक|भेट समन्वयक|ಭೇಟಿ ಸಂಯೋಜಕ|ಭೇಟಿದ ಸಂಯೋಜಕೆ
Review owner|समीक्षा अधिकारी|पडताळणी अधिकारी|तपासणी अधिकारी|ಪರಿಶೀಲನಾ ಅಧಿಕಾರಿ|ತಪಾಸಣೆ ಅಧಿಕಾರಿ
Owning department|ज़िम्मेदार विभाग|जबाबदार विभाग|जापसालदार विभाग|ಹೊಣೆಗಾರ ಇಲಾಖೆ|ಜವಾಬ್ದಾರಿ ಇಲಾಖೆ
Task formatting|कार्य विवरण का प्रारूप|कामाच्या तपशिलाचे स्वरूप|कामाच्या तपशिलाचें स्वरूप|ಕಾರ್ಯದ ವಿವರಗಳ ವಿನ್ಯಾಸ|ಕೆಲಸದ ವಿವರೊಲೆನ ನಮೂನೆ
Linked case or project reference|संबंधित प्रकरण या काम का संदर्भ|संबंधित प्रकरण किंवा कामाचा संदर्भ|जोडिल्ल्या प्रकरणाचो वा कामाचो संदर्भ|ಸಂಬಂಧಿತ ಪ್ರಕರಣ ಅಥವಾ ಯೋಜನೆಯ ಉಲ್ಲೇಖ|ಸೇರಾಯಿನ ಪ್ರಕರಣ ಅತ್ತಂಡ ಕಾಮಗಾರಿದ ಉಲ್ಲೇಖ
Job opportunity saved|रोज़गार अवसर सहेजा गया|रोजगार संधी जतन झाली|रोजगार संद जतन जाली|ಉದ್ಯೋಗಾವಕಾಶ ಉಳಿಸಲಾಗಿದೆ|ಉದ್ಯೋಗದ ಅವಕಾಶ ಒರಿಪಾದ್ ಉಂಡು
Application submitted.|आवेदन जमा हुआ।|अर्ज सादर झाला.|अर्ज धाडलो.|ಅರ್ಜಿ ಸಲ್ಲಿಸಲಾಗಿದೆ.|ಅರ್ಜಿ ಕೊರ್ಪಾದ್ ಉಂಡು.
Donor registration saved.|दाता पंजीकरण सहेजा गया।|दाता नोंदणी जतन झाली.|दाता नोंद जतन जाली.|ದಾನಿ ನೋಂದಣಿ ಉಳಿಸಲಾಗಿದೆ.|ದಾನಿ ನೋಂದಣಿ ಒರಿಪಾದ್ ಉಂಡು.
Work profile saved.|काम की प्रोफ़ाइल सहेजी गई।|कामाचे प्रोफाइल जतन झाले.|कामाचें प्रोफायल जतन जालें.|ಕೆಲಸದ ವಿವರ ಉಳಿಸಲಾಗಿದೆ.|ಕೆಲಸದ ವಿವರ ಒರಿಪಾದ್ ಉಂಡು.
Assistance request saved.|सहायता अनुरोध सहेजा गया।|मदतीची विनंती जतन झाली.|आदार विनंती जतन जाली.|ಸಹಾಯದ ವಿನಂತಿ ಉಳಿಸಲಾಗಿದೆ.|ಸಹಾಯದ ಮನವಿ ಒರಿಪಾದ್ ಉಂಡು.
Master value saved.|मुख्य मूल्य सहेजा गया।|मुख्य मूल्य जतन झाले.|मुखेल मोल जतन जालें.|ಮೂಲ ಮೌಲ್ಯ ಉಳಿಸಲಾಗಿದೆ.|ಮೌಲ್ಯ ಒರಿಪಾದ್ ಉಂಡು.
Workspace|कार्यक्षेत्र|कार्यस्थळ|कामाची सुवात|ಕಾರ್ಯಕ್ಷೇತ್ರ|ಕೆಲಸದ ಜಾಗೆ
Citizen services|नागरिक सेवाएँ|नागरिक सेवा|नागरीक सेवा|ನಾಗರಿಕ ಸೇವೆಗಳು|ನಾಗರಿಕೆರೆನ ಸೇವೆಲು
Jobs and livelihoods|रोज़गार और आजीविका|रोजगार आणि उपजीविका|रोजगार आनी उपजीविका|ಉದ್ಯೋಗ ಮತ್ತು ಜೀವನೋಪಾಯ|ಉದ್ಯೋಗ ಬೊಕ್ಕ ಜೀವನೋಪಾಯ
Constituency registers|निर्वाचन क्षेत्र रजिस्टर|मतदारसंघ नोंदवह्या|मतदारसंघ नोंदवह्यो|ಕ್ಷೇತ್ರದ ನೋಂದಣಿಗಳು|ಕ್ಷೇತ್ರದ ದಾಖಲೆಲು
Office & field|कार्यालय और क्षेत्रीय कार्य|कार्यालय आणि क्षेत्रीय काम|कार्यालय आनी क्षेत्रीय काम|ಕಚೇರಿ ಮತ್ತು ಕ್ಷೇತ್ರ ಕಾರ್ಯ|ಕಚೇರಿ ಬೊಕ್ಕ ಕ್ಷೇತ್ರ ಕೆಲಸ
Administration|प्रशासन|प्रशासन|प्रशासन|ಆಡಳಿತ|ಆಡಳಿತ
Communications|संचार|संपर्क|संपर्क|ಸಂವಹನ|ಸಂಪರ್ಕ
Communication|संचार|संपर्क|संपर्क|ಸಂವಹನ|ಸಂಪರ್ಕ
Staff|कर्मचारी|कर्मचारी|कर्मचारी|ಸಿಬ್ಬಂದಿ|ಸಿಬ್ಬಂದಿ
Party Administrator|दल प्रशासक|पक्ष प्रशासक|पक्ष प्रशासक|ಪಕ್ಷ ನಿರ್ವಾಹಕ|ಪಕ್ಷ ನಿರ್ವಾಹಕೆ
User master|उपयोगकर्ता सूची|वापरकर्ता नोंदवही|वापरपी नोंदवही|ಬಳಕೆದಾರರ ಪಟ್ಟಿ|ಬಳಕೆದಾರೆರೆನ ಪಟ್ಟಿ
Master registers|मुख्य रजिस्टर|मुख्य नोंदवह्या|मुखेल नोंदवह्यो|ಮೂಲ ನೋಂದಣಿಗಳು|ಮುಖ್ಯ ದಾಖಲೆಲು
Case categories|प्रकरण श्रेणियाँ|प्रकरण श्रेणी|प्रकरण प्रकार|ಪ್ರಕರಣ ವರ್ಗಗಳು|ಪ್ರಕರಣ ವರ್ಗೊಲು
Departments|विभाग|विभाग|विभाग|ಇಲಾಖೆಗಳು|ಇಲಾಖೆಲು
Intake channels|अनुरोध प्राप्ति माध्यम|विनंती स्वीकारण्याचे मार्ग|विनंती घेवपाचे मार्ग|ವಿನಂತಿ ಸ್ವೀಕಾರ ಮಾರ್ಗಗಳು|ಮನವಿ ಸ್ವೀಕಾರದ ಮಾರ್ಗೊಲು
Employment types|रोज़गार के प्रकार|रोजगार प्रकार|रोजगार प्रकार|ಉದ್ಯೋಗದ ವಿಧಗಳು|ಉದ್ಯೋಗದ ಬಗೆಲು
Industries and trades|उद्योग और व्यवसाय|उद्योग आणि व्यवसाय|उद्देग आनी वेवसाय|ಕೈಗಾರಿಕೆ ಮತ್ತು ವೃತ್ತಿಗಳು|ಉದ್ಯಮ ಬೊಕ್ಕ ವೃತ್ತಿಲು
Skills|कौशल|कौशल्ये|कुशळटाय|ಕೌಶಲ್ಯಗಳು|ಕೌಶಲ್ಯೊಲು
Task types|कार्य प्रकार|कामाचे प्रकार|कामाचे प्रकार|ಕಾರ್ಯದ ವಿಧಗಳು|ಕೆಲಸದ ಬಗೆಲು
Programme categories|कार्यक्रम श्रेणियाँ|कार्यक्रम श्रेणी|कार्यक्रम प्रकार|ಕಾರ್ಯಕ್ರಮ ವರ್ಗಗಳು|ಕಾರ್ಯಕ್ರಮ ವರ್ಗೊಲು
Work situations|रोज़गार की स्थितियाँ|रोजगार स्थिती|रोजगार स्थिती|ಉದ್ಯೋಗದ ಸ್ಥಿತಿಗಳು|ಉದ್ಯೋಗದ ಸ್ಥಿತಿಲು
Donor contact channels|दाता संपर्क माध्यम|दात्याशी संपर्काचे मार्ग|दात्याक संपर्क करपाचे मार्ग|ದಾನಿ ಸಂಪರ್ಕ ಮಾರ್ಗಗಳು|ದಾನಿನ ಸಂಪರ್ಕ ಮಾರ್ಗೊಲು
Add master value|मुख्य सूची में जोड़ें|मुख्य नोंदवहीत मूल्य जोडा|मुखेल नोंदवहींत जोडात|ಮೂಲ ಪಟ್ಟಿಗೆ ಮೌಲ್ಯ ಸೇರಿಸಿ|ಪಟ್ಟಿಗ್ ಮೌಲ್ಯ ಸೇರಾಲೆ
Edit master value|मुख्य सूची का मूल्य संपादित करें|मुख्य मूल्य संपादित करा|मुखेल मोल बदलात|ಮೂಲ ಮೌಲ್ಯ ತಿದ್ದಿ|ಮೌಲ್ಯ ತಿದ್ದುಲೆ
Save master value|मुख्य मूल्य सहेजें|मुख्य मूल्य जतन करा|मुखेल मोल जतन करात|ಮೂಲ ಮೌಲ್ಯ ಉಳಿಸಿ|ಮೌಲ್ಯ ಒರಿಪಾಲೆ
Choose master register|मुख्य सूची चुनें|मुख्य नोंदवही निवडा|मुखेल नोंदवही निवडात|ಮೂಲ ನೋಂದಣಿ ಆರಿಸಿ|ಮುಖ್ಯ ದಾಖಲೆ ಆಯ್ಕೆ ಮಲ್ಪುಲೆ
Display label|दिखाई देने वाला नाम|दर्शनी नाव|दिसपी नांव|ಪ್ರದರ್ಶನದ ಹೆಸರು|ತೋಜುನ ಪುದರ್
Internal note|आंतरिक टिप्पणी|अंतर्गत नोंद|भितरली नोंद|ಆಂತರಿಕ ಟಿಪ್ಪಣಿ|ಒಳಗಿನ ಟಿಪ್ಪಣಿ
User|उपयोगकर्ता|वापरकर्ता|वापरपी|ಬಳಕೆದಾರ|ಬಳಕೆದಾರೆ
Case owner|ज़िम्मेदार अधिकारी|जबाबदार अधिकारी|जापसालदार अधिकारी|ಪ್ರಕರಣದ ಹೊಣೆಗಾರ|ಪ್ರಕರಣದ ಜವಾಬ್ದಾರಿ ಅಧಿಕಾರಿ
Task owner|कार्य का ज़िम्मेदार|कामाचा जबाबदार|कामाचो जापसालदार|ಕಾರ್ಯದ ಹೊಣೆಗಾರ|ಕೆಲಸದ ಜವಾಬ್ದಾರಿ
Case Officer|प्रकरण अधिकारी|प्रकरण अधिकारी|प्रकरण अधिकारी|ಪ್ರಕರಣ ಅಧಿಕಾರಿ|ಪ್ರಕರಣ ಅಧಿಕಾರಿ
Reviewer|समीक्षक|पडताळणी अधिकारी|तपासणी अधिकारी|ಪರಿಶೀಲಕ|ಪರಿಶೀಲಕೆ
Task details|कार्य का विवरण|कामाचे तपशील|कामाचो तपशील|ಕಾರ್ಯದ ವಿವರಗಳು|ಕೆಲಸದ ವಿವರೊಲು
Task type|कार्य प्रकार|कामाचा प्रकार|कामाचो प्रकार|ಕಾರ್ಯದ ವಿಧ|ಕೆಲಸದ ಬಗೆ
Programme category|कार्यक्रम की श्रेणी|कार्यक्रम श्रेणी|कार्यक्रम प्रकार|ಕಾರ್ಯಕ್ರಮ ವರ್ಗ|ಕಾರ್ಯಕ್ರಮ ವರ್ಗೊ
Heading|शीर्षक|शीर्षक|मथळो|ಶೀರ್ಷಿಕೆ|ತಲೆಬರವು
Bold|मोटा अक्षर|ठळक|ठळक|ದಪ್ಪ ಅಕ್ಷರ|ದಪ್ಪ ಬರವು
Italic|तिरछा अक्षर|तिरपे अक्षर|तिरपीं अक्षरां|ಓರೆ ಅಕ್ಷರ|ಓರೆ ಬರವು
Bullets|बिंदु सूची|बिंदू सूची|बिंदू वळेरी|ಗುರುತು ಪಟ್ಟಿ|ಗುರುತುದ ಪಟ್ಟಿ
Numbered list|क्रमांकित सूची|क्रमांकित सूची|क्रमांकाची वळेरी|ಸಂಖ್ಯೆಯ ಪಟ್ಟಿ|ಸಂಖ್ಯೆದ ಪಟ್ಟಿ
Checklist|जाँच सूची|तपासणी यादी|तपासणी वळेरी|ಪರಿಶೀಲನಾ ಪಟ್ಟಿ|ತಪಾಸಣೆ ಪಟ್ಟಿ
Link|लिंक|दुवा|दुवो|ಕೊಂಡಿ|ಲಿಂಕ್
Code|कोड|कोड|कोड|ಕೋಡ್|ಕೋಡ್
Preview|पूर्वावलोकन|पूर्वावलोकन|पयलीं पळयात|ಮುನ್ನೋಟ|ಮುಂಚಿತ ನೋಟ
Blood donation assistance|रक्तदान सहायता|रक्तदान मदत|रगतदान आदार|ರಕ್ತದಾನ ಸಹಾಯ|ನೆತ್ತರ್ ದಾನದ ಸಹಾಯ
Register as a blood donor|रक्तदाता के रूप में पंजीकरण करें|रक्तदाता म्हणून नोंदणी करा|रगतदाता म्हणून नोंद करात|ರಕ್ತದಾನಿಯಾಗಿ ನೋಂದಾಯಿಸಿ|ನೆತ್ತರ್ ದಾನಿ ಆದು ನೋಂದಣಿ ಮಲ್ಪುಲೆ
Manage donor registration|दाता पंजीकरण प्रबंधित करें|दाता नोंदणी व्यवस्थापित करा|दात्याची नोंद सांबाळात|ದಾನಿ ನೋಂದಣಿ ನಿರ್ವಹಿಸಿ|ದಾನಿದ ನೋಂದಣಿ ನಡಪಾಲೆ
Save donor registration|दाता पंजीकरण सहेजें|दाता नोंदणी जतन करा|दात्याची नोंद जतन करात|ದಾನಿ ನೋಂದಣಿ ಉಳಿಸಿ|ದಾನಿದ ನೋಂದಣಿ ಒರಿಪಾಲೆ
Request assistance|सहायता माँगें|मदत मागा|आदार मागात|ಸಹಾಯ ಕೋರಿರಿ|ಸಹಾಯ ಕೇಣ್ಲೆ
Request blood donation assistance|रक्तदान सहायता का अनुरोध करें|रक्तदान मदत मागा|रगतदान आदार मागात|ರಕ್ತದಾನ ಸಹಾಯ ಕೋರಿರಿ|ನೆತ್ತರ್ ದಾನದ ಸಹಾಯ ಕೇಣ್ಲೆ
Blood assistance request|रक्त सहायता अनुरोध|रक्त मदतीची विनंती|रगत आदार विनंती|ರಕ್ತ ಸಹಾಯದ ವಿನಂತಿ|ನೆತ್ತರ್ ಸಹಾಯದ ಮನವಿ
Assistance requests|सहायता अनुरोध|मदतीच्या विनंत्या|आदार विनंत्यो|ಸಹಾಯದ ವಿನಂತಿಗಳು|ಸಹಾಯದ ಮನವಿಲು
Update assistance request|सहायता अनुरोध अपडेट करें|मदतीची विनंती अद्ययावत करा|आदार विनंती नवय करात|ಸಹಾಯದ ವಿನಂತಿ ನವೀಕರಿಸಿ|ಸಹಾಯದ ಮನವಿ ಹೊಸ ಮಲ್ಪುಲೆ
Save assistance request|सहायता अनुरोध सहेजें|मदतीची विनंती जतन करा|आदार विनंती जतन करात|ಸಹಾಯದ ವಿನಂತಿ ಉಳಿಸಿ|ಸಹಾಯದ ಮನವಿ ಒರಿಪಾಲೆ
Availability|उपलब्धता|उपलब्धता|उपलब्धताय|ಲಭ್ಯತೆ|ಸಿಕ್ಕುನ ಸ್ಥಿತಿ
Available|उपलब्ध|उपलब्ध|उपलब्ध|ಲಭ್ಯ|ಸಿಕ್ಕುಂಡು
Paused|रुका हुआ|स्थगित|तात्पुरतें थांबयलां|ತಾತ್ಕಾಲಿಕವಾಗಿ ನಿಲ್ಲಿಸಲಾಗಿದೆ|ತಾತ್ಕಾಲಿಕವಾಗಿ ನಿಲಿಪಾದ್ ಉಂಡು
Withdrawn|वापस लिया|मागे घेतले|फाटीं घेतलां|ಹಿಂಪಡೆಯಲಾಗಿದೆ|ಪಿರ ತೆತೊಂಡುದ್ ಉಂಡು
Hospital or blood bank|अस्पताल या रक्त बैंक|रुग्णालय किंवा रक्तपेढी|हॉस्पिटल वा रगत बँक|ಆಸ್ಪತ್ರೆ ಅಥವಾ ರಕ್ತನಿಧಿ|ಆಸ್ಪತ್ರೆ ಅತ್ತಂಡ ನೆತ್ತರ್ ಬ್ಯಾಂಕ್
Requested blood group|अनुरोधित रक्त समूह|विनंती केलेला रक्तगट|मागिल्लो रगत गट|ಕೋರಿರುವ ರಕ್ತದ ಗುಂಪು|ಕೇಂಡಿನ ನೆತ್ತರ್ ಗುಂಪು
Requested by date|आवश्यक तारीख|आवश्यक दिनांक|जाय आशिल्ली तारीख|ಅಗತ್ಯ ದಿನಾಂಕ|ಬೋಡಾಪಿನ ತಾರೀಕು
Coordination note|समन्वय टिप्पणी|समन्वय नोंद|समन्वय नोंद|ಸಮನ್ವಯ ಟಿಪ್ಪಣಿ|ಸಂಯೋಜನೆ ಟಿಪ್ಪಣಿ
Preferred contact channel|पसंदीदा संपर्क माध्यम|पसंतीचा संपर्क मार्ग|पसंतीचो संपर्क मार्ग|ಆದ್ಯತೆಯ ಸಂಪರ್ಕ ಮಾರ್ಗ|ಇಷ್ಟದ ಸಂಪರ್ಕ ಮಾರ್ಗ
Not sure|पता नहीं|माहिती नाही|खबर ना|ಖಚಿತವಿಲ್ಲ|ಗೊತ್ತಿಜ್ಜಿ
My donor registration|मेरा दाता पंजीकरण|माझी दाता नोंदणी|म्हजी दाता नोंद|ನನ್ನ ದಾನಿ ನೋಂದಣಿ|ಎನ್ನ ದಾನಿ ನೋಂದಣಿ
Consented donor availability|सहमति वाले उपलब्ध दाता|संमती दिलेले उपलब्ध दाते|संमती दिल्ली उपलब्ध दाते|ಸಮ್ಮತಿಸಿದ ದಾನಿಗಳ ಲಭ್ಯತೆ|ಒಪ್ಪಿನ ದಾನಿಲೆನ ಲಭ್ಯತೆ
Available donors|उपलब्ध दाता|उपलब्ध दाते|उपलब्ध दाते|ಲಭ್ಯ ದಾನಿಗಳು|ಸಿಕ್ಕುನ ದಾನಿಲು
Coordinating|समन्वय जारी|समन्वय सुरू|समन्वय चालू|ಸಮನ್ವಯ ನಡೆಯುತ್ತಿದೆ|ಸಂಯೋಜನೆ ಆವೊಂದ್ ಉಂಡು
Job portal|रोज़गार पोर्टल|रोजगार पोर्टल|रोजगार पोर्टल|ಉದ್ಯೋಗ ಪೋರ್ಟಲ್|ಉದ್ಯೋಗ ಪೋರ್ಟಲ್
Job applications|रोज़गार आवेदन|नोकरी अर्ज|रोजगार अर्ज|ಉದ್ಯೋಗ ಅರ್ಜಿಗಳು|ಉದ್ಯೋಗ ಅರ್ಜಿಲು
My applications|मेरे आवेदन|माझे अर्ज|म्हजे अर्ज|ನನ್ನ ಅರ್ಜಿಗಳು|ಎನ್ನ ಅರ್ಜಿಲು
Announce opportunity|अवसर घोषित करें|संधी जाहीर करा|संद जाहीर करात|ಅವಕಾಶ ಪ್ರಕಟಿಸಿ|ಅವಕಾಶ ಪ್ರಕಟ ಮಲ್ಪುಲೆ
Announce a job opportunity|रोज़गार अवसर घोषित करें|रोजगाराची संधी जाहीर करा|रोजगाराची संद जाहीर करात|ಉದ್ಯೋಗಾವಕಾಶ ಪ್ರಕಟಿಸಿ|ಉದ್ಯೋಗದ ಅವಕಾಶ ಪ್ರಕಟ ಮಲ್ಪುಲೆ
Edit job opportunity|रोज़गार अवसर संपादित करें|रोजगार संधी संपादित करा|रोजगार संद बदलात|ಉದ್ಯೋಗಾವಕಾಶ ತಿದ್ದಿ|ಉದ್ಯೋಗದ ಅವಕಾಶ ತಿದ್ದುಲೆ
View opportunity|अवसर देखें|संधी पहा|संद पळयात|ಅವಕಾಶ ನೋಡಿ|ಅವಕಾಶ ತೂಲೆ
Edit opportunity|अवसर संपादित करें|संधी संपादित करा|संद बदलात|ಅವಕಾಶ ತಿದ್ದಿ|ಅವಕಾಶ ತಿದ್ದುಲೆ
Save opportunity|अवसर सहेजें|संधी जतन करा|संद जतन करात|ಅವಕಾಶ ಉಳಿಸಿ|ಅವಕಾಶ ಒರಿಪಾಲೆ
Apply now|अभी आवेदन करें|आता अर्ज करा|आतां अर्ज करात|ಈಗ ಅರ್ಜಿ ಸಲ್ಲಿಸಿ|ಈಗ ಅರ್ಜಿ ಕೊರ್ಪುಲೆ
Apply for an opportunity|अवसर के लिए आवेदन करें|संधीसाठी अर्ज करा|संदी खातीर अर्ज करात|ಅವಕಾಶಕ್ಕೆ ಅರ್ಜಿ ಸಲ್ಲಿಸಿ|ಅವಕಾಶೊಗು ಅರ್ಜಿ ಕೊರ್ಪುಲೆ
Review applications|आवेदन जाँचें|अर्ज तपासा|अर्ज तपासात|ಅರ್ಜಿಗಳನ್ನು ಪರಿಶೀಲಿಸಿ|ಅರ್ಜಿಲೆನ್ ತಪಾಸಣೆ ಮಲ್ಪುಲೆ
Review job application|रोज़गार आवेदन जाँचें|नोकरीचा अर्ज तपासा|रोजगार अर्ज तपासात|ಉದ್ಯೋಗ ಅರ್ಜಿ ಪರಿಶೀಲಿಸಿ|ಉದ್ಯೋಗ ಅರ್ಜಿ ತಪಾಸಣೆ ಮಲ್ಪುಲೆ
Submit application|आवेदन भेजें|अर्ज सादर करा|अर्ज धाडात|ಅರ್ಜಿ ಸಲ್ಲಿಸಿ|ಅರ್ಜಿ ಕೊರ್ಪುಲೆ
Application status|आवेदन की स्थिति|अर्जाची स्थिती|अर्जाची स्थिती|ಅರ್ಜಿಯ ಸ್ಥಿತಿ|ಅರ್ಜಿದ ಸ್ಥಿತಿ
Withdraw application|आवेदन वापस लें|अर्ज मागे घ्या|अर्ज फाटीं घेयात|ಅರ್ಜಿ ಹಿಂಪಡೆಯಿರಿ|ಅರ್ಜಿ ಪಿರ ತೆಕ್ಕೊನ್ಲೆ
Withdraw|वापस लें|मागे घ्या|फाटीं घेयात|ಹಿಂಪಡೆಯಿರಿ|ಪಿರ ತೆಕ್ಕೊನ್ಲೆ
Job title|पद का नाम|पदाचे नाव|पदाचें नांव|ಹುದ್ದೆಯ ಹೆಸರು|ಹುದ್ದೆದ ಪುದರ್
Employer or organiser|नियोक्ता या आयोजक|नियोक्ता किंवा आयोजक|नियोक्ता वा आयोजक|ಉದ್ಯೋಗದಾತ ಅಥವಾ ಆಯೋಜಕ|ಉದ್ಯೋಗದಾತೆ ಅತ್ತಂಡ ಆಯೋಜಕೆ
Employment type|रोज़गार प्रकार|रोजगार प्रकार|रोजगार प्रकार|ಉದ್ಯೋಗದ ವಿಧ|ಉದ್ಯೋಗದ ಬಗೆ
Number of openings|रिक्त पदों की संख्या|रिक्त पदांची संख्या|रिकाम्या पदांची संख्या|ಖಾಲಿ ಹುದ್ದೆಗಳ ಸಂಖ್ಯೆ|ಕಾಲಿ ಹುದ್ದೆದ ಸಂಖ್ಯೆ
Job description|पद का विवरण|पदाचे वर्णन|पदाचो तपशील|ಉದ್ಯೋಗದ ವಿವರಣೆ|ಉದ್ಯೋಗದ ವಿವರ
Requirements|आवश्यकताएँ|आवश्यक अटी|गरजेच्यो अटी|ಅವಶ್ಯಕತೆಗಳು|ಬೋಡಾಪಿನವು
Relevant skills|संबंधित कौशल|संबंधित कौशल्ये|संबंधीत कुशळटाय|ಸಂಬಂಧಿತ ಕೌಶಲ್ಯಗಳು|ಸಂಬಂಧಪಟ್ಟ ಕೌಶಲ್ಯೊಲು
Experience or qualification|अनुभव या योग्यता|अनुभव किंवा पात्रता|अनुभव वा पात्रताय|ಅನುಭವ ಅಥವಾ ಅರ್ಹತೆ|ಅನುಭವ ಅತ್ತಂಡ ಅರ್ಹತೆ
Resume reference|बायोडाटा संदर्भ|बायोडाटा संदर्भ|बायोडाटा संदर्भ|ಜೀವನಚರಿತ್ರೆ ಉಲ್ಲೇಖ|ಬಯೋಡೇಟಾ ಉಲ್ಲೇಖ
Application note|आवेदन टिप्पणी|अर्जाची नोंद|अर्जाची नोंद|ಅರ್ಜಿಯ ಟಿಪ್ಪಣಿ|ಅರ್ಜಿದ ಟಿಪ್ಪಣಿ
Update for the applicant|आवेदक के लिए अपडेट|अर्जदारासाठी संदेश|अर्जदाराक संदेश|ಅರ್ಜಿದಾರರಿಗೆ ಮಾಹಿತಿ|ಅರ್ಜಿದಾರೆಗ್ ಮಾಹಿತಿ
Pay or stipend|वेतन या मानदेय|वेतन किंवा मानधन|पगार वा मानधन|ವೇತನ ಅಥವಾ ಭತ್ಯೆ|ಸಂಬಳ ಅತ್ತಂಡ ಭತ್ಯೆ
Employer|नियोक्ता|नियोक्ता|नियोक्ता|ಉದ್ಯೋಗದಾತ|ಉದ್ಯೋಗದಾತೆ
Openings|रिक्त पद|रिक्त पदे|रिकामीं पदां|ಖಾಲಿ ಹುದ್ದೆಗಳು|ಕಾಲಿ ಹುದ್ದೆಲು
Opportunity|अवसर|संधी|संद|ಅವಕಾಶ|ಅವಕಾಶ
Latest update|नवीनतम अपडेट|नवीनतम माहिती|नवी माहिती|ಇತ್ತೀಚಿನ ಮಾಹಿತಿ|ಇತ್ತೆದ ಮಾಹಿತಿ
Under review|समीक्षा में|तपासणी सुरू|तपासणी चालू|ಪರಿಶೀಲನೆಯಲ್ಲಿದೆ|ತಪಾಸಣೆಡ್ ಉಂಡು
Shortlisted|चयनित सूची में|प्राथमिक निवड|पयली निवड|ಕಿರುಪಟ್ಟಿಗೆ ಆಯ್ಕೆಯಾಗಿದೆ|ಸುರುತ ಆಯ್ಕೆ ಆಂಡ್
Interview|साक्षात्कार|मुलाखत|मुलाखत|ಸಂದರ್ಶನ|ಸಂದರ್ಶನ
Placed|नियुक्त|नियुक्त|नेमणूक जाली|ನೇಮಕವಾಗಿದೆ|ನೇಮಕ ಆಂಡ್
Work and business profile|काम और व्यवसाय प्रोफ़ाइल|काम व व्यवसाय प्रोफाइल|काम आनी वेवसाय प्रोफायल|ಕೆಲಸ ಮತ್ತು ವ್ಯವಹಾರ ವಿವರ|ಕೆಲಸ ಬೊಕ್ಕ ವ್ಯವಹಾರದ ವಿವರ
Work and business profiles|काम और व्यवसाय प्रोफ़ाइल|काम व व्यवसाय प्रोफाइल|काम आनी वेवसाय प्रोफायल|ಕೆಲಸ ಮತ್ತು ವ್ಯವಹಾರ ವಿವರಗಳು|ಕೆಲಸ ಬೊಕ್ಕ ವ್ಯವಹಾರದ ವಿವರೊಲು
Add work profile|काम की प्रोफ़ाइल जोड़ें|कामाचे प्रोफाइल जोडा|कामाचें प्रोफायल जोडात|ಕೆಲಸದ ವಿವರ ಸೇರಿಸಿ|ಕೆಲಸದ ವಿವರ ಸೇರಾಲೆ
Edit work profile|काम की प्रोफ़ाइल संपादित करें|कामाचे प्रोफाइल संपादित करा|कामाचें प्रोफायल बदलात|ಕೆಲಸದ ವಿವರ ತಿದ್ದಿ|ಕೆಲಸದ ವಿವರ ತಿದ್ದುಲೆ
Save work profile|काम की प्रोफ़ाइल सहेजें|कामाचे प्रोफाइल जतन करा|कामाचें प्रोफायल जतन करात|ಕೆಲಸದ ವಿವರ ಉಳಿಸಿ|ಕೆಲಸದ ವಿವರ ಒರಿಪಾಲೆ
Work situation|रोज़गार की स्थिति|रोजगार स्थिती|रोजगार स्थिती|ಉದ್ಯೋಗದ ಸ್ಥಿತಿ|ಉದ್ಯೋಗದ ಸ್ಥಿತಿ
Occupation or role|व्यवसाय या भूमिका|व्यवसाय किंवा भूमिका|वेवसाय वा भूमिका|ವೃತ್ತಿ ಅಥವಾ ಪಾತ್ರ|ವೃತ್ತಿ ಅತ್ತಂಡ ಪಾತ್ರ
Business or employer|व्यवसाय या नियोक्ता|व्यवसाय किंवा नियोक्ता|वेवसाय वा नियोक्ता|ವ್ಯವಹಾರ ಅಥವಾ ಉದ್ಯೋಗದಾತ|ವ್ಯವಹಾರ ಅತ್ತಂಡ ಉದ್ಯೋಗದಾತೆ
Industry or trade|उद्योग या पेशा|उद्योग किंवा व्यवसाय|उद्देग वा वेवसाय|ಕೈಗಾರಿಕೆ ಅಥವಾ ವೃತ್ತಿ|ಕೈಗಾರಿಕೆ ಅತ್ತಂಡ ವೃತ್ತಿ
Skills and services|कौशल और सेवाएँ|कौशल्ये आणि सेवा|कुशळटाय आनी सेवा|ಕೌಶಲ್ಯ ಮತ್ತು ಸೇವೆಗಳು|ಕೌಶಲ್ಯ ಬೊಕ್ಕ ಸೇವೆಲು
Skills from the master register|मुख्य सूची के कौशल|मुख्य नोंदवहीतील कौशल्ये|मुखेल नोंदवहींतली कुशळटाय|ಮೂಲ ಪಟ್ಟಿಯ ಕೌಶಲ್ಯಗಳು|ಪಟ್ಟಿದ ಕೌಶಲ್ಯೊಲು
Interested in job opportunities|रोज़गार अवसरों में रुचि|रोजगार संधींमध्ये स्वारस्य|रोजगार संदींत रुची|ಉದ್ಯೋಗಾವಕಾಶದಲ್ಲಿ ಆಸಕ್ತಿ|ಉದ್ಯೋಗದ ಅವಕಾಶೊಡು ಆಸಕ್ತಿ
My profile|मेरी प्रोफ़ाइल|माझे प्रोफाइल|म्हजें प्रोफायल|ನನ್ನ ವಿವರ|ಎನ್ನ ವಿವರ
Employed|कार्यरत|नोकरीत|नोकरींत|ಉದ್ಯೋಗದಲ್ಲಿದ್ದಾರೆ|ಕೆಲಸೊಡು ಉಲ್ಲೆರ್
Self-employed|स्वरोज़गार|स्वयंरोजगार|स्वयंरोजगार|ಸ್ವಯಂ ಉದ್ಯೋಗ|ಸ್ವಂತ ಉದ್ಯೋಗ
Business owner|व्यवसाय स्वामी|व्यवसाय मालक|वेवसाय मालक|ವ್ಯವಹಾರದ ಮಾಲೀಕ|ವ್ಯವಹಾರದ ಯಜಮಾನ
Seeking work|काम खोज रहे हैं|कामाच्या शोधात|काम सोदता|ಕೆಲಸ ಹುಡುಕುತ್ತಿದ್ದಾರೆ|ಕೆಲಸ ನಾಡೊಂದ್ ಉಲ್ಲೆರ್
Student|विद्यार्थी|विद्यार्थी|विद्यार्थी|ವಿದ್ಯಾರ್ಥಿ|ವಿದ್ಯಾರ್ಥಿ
Retired|सेवानिवृत्त|सेवानिवृत्त|निवृत्त|ನಿವೃತ್ತ|ನಿವೃತ್ತೆ
Full-time|पूर्णकालिक|पूर्णवेळ|पूर्णवेळ|ಪೂರ್ಣಾವಧಿ|ಪೂರಾ ಸಮಯ
Part-time|अंशकालिक|अर्धवेळ|अर्धवेळ|ಅರೆಕಾಲಿಕ|ಅರೆ ಸಮಯ
Apprenticeship|प्रशिक्षुता|शिकाऊ उमेदवारी|शिकपी प्रशिक्षण|ಶಿಶಿಕ್ಷಣ|ಕಲ್ತಿನ ತರಬೇತಿ
Internship|इंटर्नशिप|प्रशिक्षणार्थी संधी|इंटर्नशिप|ಇಂಟರ್ನ್‌ಶಿಪ್|ಇಂಟರ್ನ್‌ಶಿಪ್
Contract|अनुबंध|करार|करार|ಗುತ್ತಿಗೆ|ಒಪ್ಪಂದ
Training|प्रशिक्षण|प्रशिक्षण|प्रशिक्षण|ತರಬೇತಿ|ತರಬೇತಿ
(optional)| (वैकल्पिक)| (ऐच्छिक)| (पर्यायी)| (ಐಚ್ಛಿಕ)| (ಐಚ್ಛಿಕ)
Choose…|चुनें…|निवडा…|निवडात…|ಆರಿಸಿ…|ಆಯ್ಕೆ ಮಲ್ಪುಲೆ…
Unassigned|आवंटित नहीं|वाटप झालेले नाही|वांटून दिवंक ना|ನಿಯೋಜಿಸಿಲ್ಲ|ವಹಿಸಾದ್ ಇಜ್ಜಿ
Not assigned|आवंटित नहीं|वाटप झालेले नाही|वांटून दिवंक ना|ನಿಯೋಜಿಸಿಲ್ಲ|ವಹಿಸಾದ್ ಇಜ್ಜಿ
Advanced search|उन्नत खोज|प्रगत शोध|प्रगत सोद|ಸುಧಾರಿತ ಹುಡುಕಾಟ|ಸುಧಾರಿತ ನಾಡುವಿಕೆ
Default order|मूल क्रम|मूळ क्रम|मूळ क्रम|ಪೂರ್ವನಿಯೋಜಿತ ಕ್ರಮ|ಮೂಲ ಕ್ರಮ
Newest date|सबसे नई तारीख|नवीनतम दिनांक|नवी तारीख|ಇತ್ತೀಚಿನ ದಿನಾಂಕ|ಇತ್ತೆದ ತಾರೀಕು
Oldest date|सबसे पुरानी तारीख|सर्वात जुना दिनांक|सगळ्यांत पोरणी तारीख|ಹಳೆಯ ದಿನಾಂಕ|ಪೊರ್ತು ತಾರೀಕು
Exact reference|सटीक संदर्भ|अचूक संदर्भ|नेमको संदर्भ|ನಿಖರ ಉಲ್ಲೇಖ|ನಿಖರ ಉಲ್ಲೇಖ
All employment types|सभी रोज़गार प्रकार|सर्व रोजगार प्रकार|सगळे रोजगार प्रकार|ಎಲ್ಲ ಉದ್ಯೋಗದ ವಿಧಗಳು|ಮಾತಾ ಉದ್ಯೋಗದ ಬಗೆಲು
All industries|सभी उद्योग|सर्व उद्योग|सगळे उद्देग|ಎಲ್ಲ ಕೈಗಾರಿಕೆಗಳು|ಮಾತಾ ಉದ್ಯಮಲು
All task types|सभी कार्य प्रकार|सर्व कामाचे प्रकार|सगळे कामाचे प्रकार|ಎಲ್ಲ ಕಾರ್ಯ ವಿಧಗಳು|ಮಾತಾ ಕೆಲಸದ ಬಗೆಲು
All skills|सभी कौशल|सर्व कौशल्ये|सगळी कुशळटाय|ಎಲ್ಲ ಕೌಶಲ್ಯಗಳು|ಮಾತಾ ಕೌಶಲ್ಯೊಲು
All work situations|रोज़गार की सभी स्थितियाँ|सर्व रोजगार स्थिती|सगळ्यो रोजगार स्थिती|ಎಲ್ಲ ಉದ್ಯೋಗ ಸ್ಥಿತಿಗಳು|ಮಾತಾ ಉದ್ಯೋಗ ಸ್ಥಿತಿಲು
All blood groups|सभी रक्त समूह|सर्व रक्तगट|सगळे रगत गट|ಎಲ್ಲ ರಕ್ತದ ಗುಂಪುಗಳು|ಮಾತಾ ನೆತ್ತರ್ ಗುಂಪುಲು
All owners|सभी ज़िम्मेदार|सर्व जबाबदार|सगळे जापसालदार|ಎಲ್ಲ ಹೊಣೆಗಾರರು|ಮಾತಾ ಜವಾಬ್ದಾರಿ ವಹಿಸಿನಕುಲು
All priorities|सभी प्राथमिकताएँ|सर्व प्राधान्ये|सगळीं प्राधान्यां|ಎಲ್ಲ ಆದ್ಯತೆಗಳು|ಮಾತಾ ಆದ್ಯತೆಲು
All departments|सभी विभाग|सर्व विभाग|सगळे विभाग|ಎಲ್ಲ ಇಲಾಖೆಗಳು|ಮಾತಾ ಇಲಾಖೆಲು
All statuses|सभी स्थितियाँ|सर्व स्थिती|सगळ्यो स्थिती|ಎಲ್ಲ ಸ್ಥಿತಿಗಳು|ಮಾತಾ ಸ್ಥಿತಿಲು
All categories|सभी श्रेणियाँ|सर्व श्रेणी|सगळे प्रकार|ಎಲ್ಲ ವರ್ಗಗಳು|ಮಾತಾ ವರ್ಗೊಲು
Search title, reference or ward|शीर्षक, संदर्भ या वार्ड खोजें|शीर्षक, संदर्भ किंवा प्रभाग शोधा|मथळो, संदर्भ वा प्रभाग सोदात|ಶೀರ್ಷಿಕೆ, ಉಲ್ಲೇಖ ಅಥವಾ ವಾರ್ಡ್ ಹುಡುಕಿ|ತಲೆಬರವು, ಉಲ್ಲೇಖ ಅತ್ತಂಡ ವಾರ್ಡ್ ನಾಡುಲೆ
`.trim();

result = {operationsLanguage};
ready = true;
return result;
};
})();
portableModules["language.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const {operationsLanguage} = portableModules["locale-operations.js"]();
const languages={en:'English',hi:'हिन्दी',mr:'मराठी',kok:'कोंकणी',kn:'ಕನ್ನಡ',tcy:'ತುಳು'};
const bank=`
Choose language|भाषा चुनें|भाषा निवडा|भास निवडात|ಭಾಷೆ ಆಯ್ಕೆಮಾಡಿ|ಬಾಸೆ ಆಯ್ಕೆ ಮಲ್ಪುಲೆ
Sign in|साइन इन करें|साइन इन करा|सायन इन करात|ಸೈನ್ ಇನ್ ಮಾಡಿ|ಸೈನ್ ಇನ್ ಮಲ್ಪುಲೆ
Sign out|साइन आउट करें|साइन आउट करा|सायन आउट करात|ಸೈನ್ ಔಟ್ ಮಾಡಿ|ಸೈನ್ ಔಟ್ ಮಲ್ಪುಲೆ
Switch role|भूमिका बदलें|भूमिका बदला|भूमिका बदलात|ಪಾತ್ರ ಬದಲಿಸಿ|ಪಾತ್ರ ಬದಲಾಯಿಸಾಲೆ
Open workspace|कार्यक्षेत्र खोलें|कार्यक्षेत्र उघडा|कामाची सुवात उगडात|ಕಾರ್ಯಕ್ಷೇತ್ರ ತೆರೆಯಿರಿ|ಕೆಲಸದ ಜಾಗ ತಿರಪುಲೆ
Enter the demo|डेमो खोलें|डेमो उघडा|डेमो उगडात|ಪ್ರಾತ್ಯಕ್ಷಿಕೆ ತೆರೆಯಿರಿ|ಮಾದರಿ ತಿರಪುಲೆ
Choose your role|अपनी भूमिका चुनें|आपली भूमिका निवडा|तुमची भूमिका निवडात|ನಿಮ್ಮ ಪಾತ್ರವನ್ನು ಆರಿಸಿ|ನಿಕ್ಲೆನ ಪಾತ್ರ ಆಯ್ಕೆ ಮಲ್ಪುಲೆ
Demo username|डेमो उपयोगकर्ता नाम|डेमो वापरकर्ता नाव|डेमो वापरप्याचें नांव|ಮಾದರಿ ಬಳಕೆದಾರ ಹೆಸರು|ಮಾದರಿ ಬಳಕೆದಾರೆನ ಪುದರ್
Demo password|डेमो पासवर्ड|डेमो संकेतशब्द|डेमो पासवर्ड|ಮಾದರಿ ಗುಪ್ತಪದ|ಮಾದರಿ ಪಾಸ್‌ವರ್ಡ್
Show password|पासवर्ड दिखाएँ|संकेतशब्द दाखवा|पासवर्ड दाखयात|ಗುಪ್ತಪದ ತೋರಿಸಿ|ಪಾಸ್‌ವರ್ಡ್ ತೋಜಾವುಲೆ
Hide password|पासवर्ड छिपाएँ|संकेतशब्द लपवा|पासवर्ड लिपयात|ಗುಪ್ತಪದ ಮರೆಮಾಡಿ|ಪಾಸ್‌ವರ್ಡ್ ದೆಪ್ಪುಲೆ
Remember this role on this device|इस डिवाइस पर भूमिका याद रखें|या उपकरणावर भूमिका लक्षात ठेवा|ह्या उपकरणार भूमिका याद दवरात|ಈ ಸಾಧನದಲ್ಲಿ ಪಾತ್ರ ನೆನಪಿಡಿ|ಈ ಸಾಧನೊಡು ಪಾತ್ರ ನೆಂಪು ದೀಲೆ
Use sample sign-in|नमूना साइन इन का उपयोग करें|नमुना साइन इन वापरा|नमुना सायन इन वापरात|ಮಾದರಿ ಸೈನ್ ಇನ್ ಬಳಸಿ|ಮಾದರಿ ಸೈನ್ ಇನ್ ಉಪಯೋಗ ಮಲ್ಪುಲೆ
Demo access|डेमो प्रवेश|डेमो प्रवेश|डेमो प्रवेश|ಮಾದರಿ ಪ್ರವೇಶ|ಮಾದರಿ ಪ್ರವೇಶ
Public website|सार्वजनिक वेबसाइट|सार्वजनिक संकेतस्थळ|सार्वजनिक संकेतथळ|ಸಾರ್ವಜನಿಕ ಜಾಲತಾಣ|ಸಾರ್ವಜನಿಕ ಜಾಲತಾಣ
Visit the public website|सार्वजनिक वेबसाइट देखें|सार्वजनिक संकेतस्थळ पहा|सार्वजनिक संकेतथळ पळयात|ಸಾರ್ವಜನಿಕ ಜಾಲತಾಣ ನೋಡಿ|ಸಾರ್ವಜನಿಕ ಜಾಲತಾಣ ತೂಲೆ
Choose a role to explore its workflows. This prototype uses demonstration credentials.|कार्यप्रवाह देखने के लिए भूमिका चुनें। इस प्रोटोटाइप में नमूना प्रवेश विवरण का उपयोग होता है।|कार्यप्रवाह पाहण्यासाठी भूमिका निवडा. या नमुन्यात प्रात्यक्षिक प्रवेश तपशील वापरले जातात.|कामाची पद्दत पळोवपाक भूमिका निवडात. ह्या नमुन्यांत डेमो प्रवेश तपशील वापरतात.|ಕಾರ್ಯವಿಧಾನಗಳನ್ನು ನೋಡಲು ಪಾತ್ರ ಆರಿಸಿ. ಈ ಮಾದರಿ ಪ್ರಾತ್ಯಕ್ಷಿಕೆ ಪ್ರವೇಶವನ್ನು ಬಳಸುತ್ತದೆ.|ಕೆಲಸದ ಕ್ರಮ ತೂವರೆ ಪಾತ್ರ ಆಯ್ಕೆ ಮಲ್ಪುಲೆ. ಈ ಮಾದರಿಡ್ ಪ್ರದರ್ಶನ ಪ್ರವೇಶ ಉಂಡು.
Services where people live.|लोगों के पास सेवाएँ।|नागरिकांच्या जवळ सेवा.|लोकां मेरेन सेवा.|ಜನರ ಬಳಿಯಲ್ಲೇ ಸೇವೆಗಳು.|ಜನಕ್ಲೆನ ದಗೆತ ಸೇವೆಲು.
One place to follow constituency requests, public works, and household services.|निर्वाचन क्षेत्र के अनुरोध, सार्वजनिक कार्य और परिवार सेवाएँ एक जगह।|मतदारसंघातील विनंत्या, सार्वजनिक कामे आणि कुटुंब सेवा एकाच ठिकाणी.|मतदारसंघांतल्यो विनंत्यो, सार्वजनिक कामां आनी कुटुंब सेवा एकाच सुवातेर.|ಕ್ಷೇತ್ರದ ವಿನಂತಿಗಳು, ಸಾರ್ವಜನಿಕ ಕಾಮಗಾರಿಗಳು ಮತ್ತು ಕುಟುಂಬ ಸೇವೆಗಳು ಒಂದೇ ತಾಣದಲ್ಲಿ.|ಕ್ಷೇತ್ರದ ಮನವಿಲು, ಸಾರ್ವಜನಿಕ ಕಾಮಗಾರಿ ಬೊಕ್ಕ ಕುಟುಂಬ ಸೇವೆಲು ಒಂಜೇ ಜಾಗೆಡ್.
Representative|प्रतिनिधि|प्रतिनिधी|प्रतिनिधी|ಪ್ರತಿನಿಧಿ|ಪ್ರತಿನಿಧಿ
Councillor|पार्षद|नगरसेवक|नगरसेवक|ನಗರಸಭಾ ಸದಸ್ಯ|ನಗರಸಭಾ ಸದಸ್ಯೆ
Office Supervisor|कार्यालय पर्यवेक्षक|कार्यालय पर्यवेक्षक|कार्यालय देखरेखदार|ಕಚೇರಿ ಮೇಲ್ವಿಚಾರಕ|ಕಚೇರಿ ಮೇಲ್ವಿಚಾರಕೆ
Case Officer|प्रकरण अधिकारी|प्रकरण अधिकारी|प्रकरण अधिकारी|ಪ್ರಕರಣ ಅಧಿಕಾರಿ|ಪ್ರಕರಣ ಅಧಿಕಾರಿ
Data Steward|डेटा प्रबंधक|डेटा व्यवस्थापक|म्हायती वेवस्थापक|ದತ್ತಾಂಶ ನಿರ್ವಾಹಕ|ದತ್ತಾಂಶ ನಿರ್ವಾಹಕೆ
Field Coordinator|क्षेत्र समन्वयक|क्षेत्र समन्वयक|क्षेत्र समन्वयक|ಕ್ಷೇತ್ರ ಸಂಯೋಜಕ|ಕ್ಷೇತ್ರ ಸಂಯೋಜಕೆ
Citizen|नागरिक|नागरिक|नागरीक|ನಾಗರಿಕ|ನಾಗರಿಕೆ
Platform Administrator|प्लेटफ़ॉर्म प्रशासक|प्लॅटफॉर्म प्रशासक|मंच प्रशासक|ವೇದಿಕೆ ನಿರ್ವಾಹಕ|ವೇದಿಕೆ ನಿರ್ವಾಹಕೆ
Representative Command Centre|प्रतिनिधि नियंत्रण केंद्र|प्रतिनिधी नियंत्रण केंद्र|प्रतिनिधी नियंत्रण केंद्र|ಪ್ರತಿನಿಧಿ ನಿಯಂತ್ರಣ ಕೇಂದ್ರ|ಪ್ರತಿನಿಧಿ ನಿಯಂತ್ರಣ ಕೇಂದ್ರ
Constituency Office Portal|निर्वाचन क्षेत्र कार्यालय पोर्टल|मतदारसंघ कार्यालय पोर्टल|मतदारसंघ कार्यालय पोर्टल|ಕ್ಷೇತ್ರ ಕಚೇರಿ ಪೋರ್ಟಲ್|ಕ್ಷೇತ್ರ ಕಚೇರಿ ಪೋರ್ಟಲ್
Field Coordinator App|क्षेत्र समन्वयक ऐप|क्षेत्र समन्वयक ॲप|क्षेत्र समन्वयक ॲप|ಕ್ಷೇತ್ರ ಸಂಯೋಜಕ ಆ್ಯಪ್|ಕ್ಷೇತ್ರ ಸಂಯೋಜಕ ಆ್ಯಪ್
Citizen App|नागरिक ऐप|नागरिक ॲप|नागरीक ॲप|ನಾಗರಿಕ ಆ್ಯಪ್|ನಾಗರಿಕ ಆ್ಯಪ್
Public Website|सार्वजनिक वेबसाइट|सार्वजनिक संकेतस्थळ|सार्वजनिक संकेतथळ|ಸಾರ್ವಜನಿಕ ಜಾಲತಾಣ|ಸಾರ್ವಜನಿಕ ಜಾಲತಾಣ
Platform Administration|प्लेटफ़ॉर्म प्रशासन|प्लॅटफॉर्म प्रशासन|मंच प्रशासन|ವೇದಿಕೆ ಆಡಳಿತ|ವೇದಿಕೆ ಆಡಳಿತ
Home|मुखपृष्ठ|मुखपृष्ठ|मुखेल पान|ಮುಖಪುಟ|ಮುಖಪುಟ
Requests|अनुरोध|विनंत्या|विनंत्यो|ವಿನಂತಿಗಳು|ಮನವಿಲು
My requests|मेरे अनुरोध|माझ्या विनंत्या|म्हज्यो विनंत्यो|ನನ್ನ ವಿನಂತಿಗಳು|ಎನ್ನ ಮನವಿಲು
Raise a request|अनुरोध दर्ज करें|विनंती नोंदवा|विनंती नोंद करात|ವಿನಂತಿ ಸಲ್ಲಿಸಿ|ಮನವಿ ಕೊರ್ಪುಲೆ
Track a request|अनुरोध की स्थिति देखें|विनंतीची स्थिती पहा|विनंतीची स्थिती पळयात|ವಿನಂತಿಯ ಸ್ಥಿತಿ ನೋಡಿ|ಮನವಿದ ಸ್ಥಿತಿ ತೂಲೆ
Data feeds|डेटा स्रोत|डेटा स्रोत|म्हायतीचे स्रोत|ದತ್ತಾಂಶ ಮೂಲಗಳು|ದತ್ತಾಂಶ ಮೂಲೊಲು
Population explorer|जनसंख्या विवरण|लोकसंख्या तपशील|लोकसंख्या तपशील|ಜನಸಂಖ್ಯಾ ವಿವರ|ಜನಸಂಖ್ಯಾ ವಿವರ
Constituency master|निर्वाचन क्षेत्र अभिलेख|मतदारसंघ नोंदवही|मतदारसंघ नोंदवही|ಕ್ಷೇತ್ರ ದಾಖಲೆ|ಕ್ಷೇತ್ರ ದಾಖಲೆ
Households|परिवार|कुटुंबे|कुटुंबां|ಕುಟುಂಬಗಳು|ಕುಟುಂಬೊಲು
My household|मेरा परिवार|माझे कुटुंब|म्हजें कुटुंब|ನನ್ನ ಕುಟುಂಬ|ಎನ್ನ ಕುಟುಂಬ
Notifications|सूचनाएँ|सूचना|सुचोवण्यो|ಅಧಿಸೂಚನೆಗಳು|ತೆಲಿಪುಲು
Notification inbox|सूचना इनबॉक्स|सूचना इनबॉक्स|सुचोवण्यांचो इनबॉक्स|ಅಧಿಸೂಚನೆ ಪೆಟ್ಟಿಗೆ|ತೆಲಿಪುದ ಪೆಟ್ಟಿಗೆ
Office notifications|कार्यालय की सूचनाएँ|कार्यालयाच्या सूचना|कार्यालयाच्यो सुचोवण्यो|ಕಚೇರಿ ಅಧಿಸೂಚನೆಗಳು|ಕಚೇರಿದ ತೆಲಿಪುಲು
Development works|विकास कार्य|विकासकामे|उदरगत कामां|ಅಭಿವೃದ್ಧಿ ಕಾಮಗಾರಿಗಳು|ಅಭಿವೃದ್ಧಿ ಕಾಮಗಾರಿಲು
Programmes|कार्यक्रम|कार्यक्रम|कार्यक्रम|ಕಾರ್ಯಕ್ರಮಗಳು|ಕಾರ್ಯಕ್ರಮೊಲು
Welfare schemes|कल्याण योजनाएँ|कल्याणकारी योजना|कल्याण येवजण्यो|ಕಲ್ಯಾಣ ಯೋಜನೆಗಳು|ಕಲ್ಯಾಣ ಯೋಜನೆಲು
Services|सेवाएँ|सेवा|सेवा|ಸೇವೆಗಳು|ಸೇವೆಲು
Appointments|मुलाकातें|भेटी|भेटी|ನೇಮಕಾತಿಗಳು|ಭೇಟಿಲು
Team tasks|टीम के कार्य|संघाची कामे|पंगडाचीं कामां|ತಂಡದ ಕೆಲಸಗಳು|ತಂಡದ ಕೆಲಸೊಲು
Tasks|कार्य|कामे|कामां|ಕೆಲಸಗಳು|ಕೆಲಸೊಲು
Field visits|क्षेत्र दौरे|क्षेत्र भेटी|क्षेत्र भेटी|ಕ್ಷೇತ್ರ ಭೇಟಿಗಳು|ಕ್ಷೇತ್ರ ಭೇಟಿಲು
Correspondence|पत्राचार|पत्रव्यवहार|पत्रवेव्हार|ಪತ್ರವ್ಯವಹಾರ|ಪತ್ರ ವ್ಯವಹಾರ
Communications|संचार|संपर्क|संपर्क|ಸಂವಹನ|ಸಂಪರ್ಕ
Reports|रिपोर्ट|अहवाल|अहवाल|ವರದಿಗಳು|ವರದಿಲು
Reports & documents|रिपोर्ट और दस्तावेज़|अहवाल आणि कागदपत्रे|अहवाल आनी कागदपत्रां|ವರದಿಗಳು ಮತ್ತು ದಾಖಲೆಗಳು|ವರದಿಲು ಬೊಕ್ಕ ದಾಖಲೆಲು
Development plan|विकास योजना|विकास आराखडा|उदरगत येवजण|ಅಭಿವೃದ್ಧಿ ಯೋಜನೆ|ಅಭಿವೃದ್ಧಿ ಯೋಜನೆ
Office assistant|कार्यालय सहायक|कार्यालय सहाय्यक|कार्यालय आदारक|ಕಚೇರಿ ಸಹಾಯಕ|ಕಚೇರಿ ಸಹಾಯಕೆ
Contact|संपर्क|संपर्क|संपर्क|ಸಂಪರ್ಕ|ಸಂಪರ್ಕ
Workspaces|कार्यक्षेत्र|कार्यक्षेत्रे|कामाच्यो सुवाती|ಕಾರ್ಯಕ್ಷೇತ್ರಗಳು|ಕೆಲಸದ ಜಾಗೆಲು
Roles & access|भूमिकाएँ और प्रवेश|भूमिका आणि प्रवेश|भूमिका आनी प्रवेश|ಪಾತ್ರಗಳು ಮತ್ತು ಪ್ರವೇಶ|ಪಾತ್ರ ಬೊಕ್ಕ ಪ್ರವೇಶ
Audit history|ऑडिट इतिहास|लेखापरीक्षण इतिहास|लेखा तपासणी इतिहास|ಲೆಕ್ಕಪರಿಶೋಧನೆ ಇತಿಹಾಸ|ಲೆಕ್ಕ ಪರಿಶೀಲನೆ ಇತಿಹಾಸ
All prototypes|सभी प्रोटोटाइप|सर्व नमुने|सगळे नमुने|ಎಲ್ಲ ಮಾದರಿಗಳು|ಮಾತಾ ಮಾದರಿಲು
Page help|पृष्ठ सहायता|पृष्ठ मदत|पानाची मदत|ಪುಟ ಸಹಾಯ|ಪುಟದ ಸಹಾಯ
About this demo|इस डेमो के बारे में|या डेमोविषयी|ह्या डेमो विशीं|ಈ ಮಾದರಿಯ ಬಗ್ಗೆ|ಈ ಮಾದರಿದ ಬಗ್ಗೆ
How can we help today?|आज हम आपकी कैसे मदद करें?|आज आम्ही आपली कशी मदत करू?|आयज आमी तुमकां कशी मदत करूं?|ಇಂದು ನಾವು ಹೇಗೆ ಸಹಾಯ ಮಾಡಬಹುದು?|ಇನಿ ಎಂಚ ಸಹಾಯ ಮಲ್ಪೊಲಿ?
Your constituency, within reach.|आपका निर्वाचन क्षेत्र, आपकी पहुँच में।|आपला मतदारसंघ, आपल्या आवाक्यात.|तुमचो मतदारसंघ तुमच्या हातांत.|ನಿಮ್ಮ ಕ್ಷೇತ್ರ, ನಿಮ್ಮ ಕೈಗೆಟುಕುವಂತೆ.|ನಿಕ್ಲೆನ ಕ್ಷೇತ್ರ, ನಿಕ್ಲೆನ ಕೈಟ್.
Constituency operations|निर्वाचन क्षेत्र संचालन|मतदारसंघ कामकाज|मतदारसंघ कामकाज|ಕ್ಷೇತ್ರ ಕಾರ್ಯಾಚರಣೆ|ಕ್ಷೇತ್ರದ ಕೆಲಸ
Constituency performance|निर्वाचन क्षेत्र का प्रदर्शन|मतदारसंघाची कामगिरी|मतदारसंघाची कामगिरी|ಕ್ಷೇತ್ರದ ಕಾರ್ಯಕ್ಷಮತೆ|ಕ್ಷೇತ್ರದ ಕೆಲಸದ ಫಲಿತಾಂಶ
Applications|अनुप्रयोग|ॲप्स|ॲपां|ಅನ್ವಯಿಕೆಗಳು|ಆ್ಯಪ್‌ಲು
How it works|यह कैसे काम करता है|हे कसे काम करते|हें कशें चलता|ಇದು ಹೇಗೆ ಕೆಲಸ ಮಾಡುತ್ತದೆ|ಉಂದು ಎಂಚ ಕೆಲಸ ಮಲ್ಪುಂಡು
Data & reports|डेटा और रिपोर्ट|डेटा आणि अहवाल|म्हायती आनी अहवाल|ದತ್ತಾಂಶ ಮತ್ತು ವರದಿಗಳು|ದತ್ತಾಂಶ ಬೊಕ್ಕ ವರದಿಲು
Choose your workspace|अपना कार्यक्षेत्र चुनें|आपले कार्यक्षेत्र निवडा|तुमची कामाची सुवात निवडात|ನಿಮ್ಮ ಕಾರ್ಯಕ್ಷೇತ್ರ ಆರಿಸಿ|ನಿಕ್ಲೆನ ಕೆಲಸದ ಜಾಗ ಆಯ್ಕೆ ಮಲ್ಪುಲೆ
Explore applications|अनुप्रयोग देखें|ॲप्स पहा|ॲपां पळयात|ಅನ್ವಯಿಕೆಗಳನ್ನು ನೋಡಿ|ಆ್ಯಪ್‌ಲು ತೂಲೆ
Open the Office Portal|कार्यालय पोर्टल खोलें|कार्यालय पोर्टल उघडा|कार्यालय पोर्टल उगडात|ಕಚೇರಿ ಪೋರ್ಟಲ್ ತೆರೆಯಿರಿ|ಕಚೇರಿ ಪೋರ್ಟಲ್ ತಿರಪುಲೆ
One constituency.|एक निर्वाचन क्षेत्र।|एक मतदारसंघ.|एक मतदारसंघ.|ಒಂದು ಕ್ಷೇತ್ರ.|ಒಂಜಿ ಕ್ಷೇತ್ರ.
Every service connected.|सभी सेवाएँ जुड़ी हुई।|सर्व सेवा जोडलेल्या.|सगळीं सेवा जोडिल्लीं.|ಎಲ್ಲ ಸೇವೆಗಳು ಸಂಪರ್ಕದಲ್ಲಿವೆ.|ಮಾತಾ ಸೇವೆಲು ಒಟ್ಟುಗೂಡ್ದ್ ಉಂಡು.
Title|शीर्षक|शीर्षक|शीर्षक|ಶೀರ್ಷಿಕೆ|ತರೆಬರವು
Category|श्रेणी|प्रकार|वर्ग|ವರ್ಗ|ವರ್ಗ
Locality|इलाका|परिसर|वाठार|ಪ್ರದೇಶ|ಜಾಗೆ
Status|स्थिति|स्थिती|स्थिती|ಸ್ಥಿತಿ|ಸ್ಥಿತಿ
Priority|प्राथमिकता|प्राधान्य|प्राधान्य|ಆದ್ಯತೆ|ಆದ್ಯತೆ
Date|तिथि|दिनांक|तारीख|ದಿನಾಂಕ|ದಿನಾಂಕ
Search|खोजें|शोधा|सोदात|ಹುಡುಕಿ|ನಾಡುಲೆ
All statuses|सभी स्थितियाँ|सर्व स्थिती|सगळ्यो स्थिती|ಎಲ್ಲ ಸ್ಥಿತಿಗಳು|ಮಾತಾ ಸ್ಥಿತಿ
All wards|सभी वार्ड|सर्व प्रभाग|सगळे प्रभाग|ಎಲ್ಲ ವಾರ್ಡ್‌ಗಳು|ಮಾತಾ ವಾರ್ಡ್‌ಲು
All 30 wards|सभी 30 वार्ड|सर्व 30 प्रभाग|सगळे 30 प्रभाग|ಎಲ್ಲ 30 ವಾರ್ಡ್‌ಗಳು|ಮಾತಾ 30 ವಾರ್ಡ್‌ಲು
Default order|मूल क्रम|मूळ क्रम|मूळ क्रम|ಪೂರ್ವನಿಯೋಜಿತ ಕ್ರಮ|ಮೊದಲ ಕ್ರಮ
Reset filters|फ़िल्टर रीसेट करें|फिल्टर रीसेट करा|फिल्टर रीसेट करात|ಶೋಧಕಗಳನ್ನು ಮರುಹೊಂದಿಸಿ|ಫಿಲ್ಟರ್ ಮರು ಹೊಂದಿಸಾಲೆ
Previous|पिछला|मागील|फाटलो|ಹಿಂದಿನ|ಪಿರೈತ
Next|अगला|पुढील|फुडलो|ಮುಂದಿನ|ದುಂಬುದ
View|देखें|पहा|पळयात|ನೋಡಿ|ತೂಲೆ
Edit|संपादित करें|संपादित करा|बदलात|ತಿದ್ದುಪಡಿ ಮಾಡಿ|ತಿದ್ದುಪಡಿ ಮಲ್ಪುಲೆ
Cancel|रद्द करें|रद्द करा|रद्द करात|ರದ್ದು ಮಾಡಿ|ರದ್ದು ಮಲ್ಪುಲೆ
Save|सहेजें|जतन करा|जतन करात|ಉಳಿಸಿ|ಉಳಿಪುಲೆ
Save changes|बदलाव सहेजें|बदल जतन करा|बदल जतन करात|ಬದಲಾವಣೆ ಉಳಿಸಿ|ಬದಲಾವಣೆ ಉಳಿಪುಲೆ
Submit request|अनुरोध भेजें|विनंती पाठवा|विनंती धाडात|ವಿನಂತಿ ಸಲ್ಲಿಸಿ|ಮನವಿ ಕೊರ್ಪುಲೆ
Describe the issue or question|समस्या या प्रश्न का वर्णन करें|समस्या किंवा प्रश्न सांगा|समस्या वा प्रस्न सांगात|ಸಮಸ್ಯೆ ಅಥವಾ ಪ್ರಶ್ನೆಯನ್ನು ವಿವರಿಸಿ|ತೊಂದರೆ ಅತ್ತಂಡ ಪ್ರಶ್ನೆ ಪನ್ಲೆ
Nearby landmark|पास का पहचान चिह्न|जवळची खूण|लागींची खूण|ಹತ್ತಿರದ ಗುರುತು|ದಗೆತ ಗುರುತು
Previous request reference|पिछले अनुरोध का संदर्भ|मागील विनंतीचा संदर्भ|फाटल्या विनंतीचो संदर्भ|ಹಿಂದಿನ ವಿನಂತಿ ಉಲ್ಲೇಖ|ಪಿರೈತ ಮನವಿದ ಉಲ್ಲೇಖ
Preferred update channel|अपडेट का पसंदीदा माध्यम|अद्यतनाचे पसंतीचे माध्यम|ताजी म्हायती मेळोवपाचें माध्यम|ನವೀಕರಣದ ಆದ್ಯ ಮಾಧ್ಯಮ|ಹೊಸ ವಿಚಾರದ ಮಾಧ್ಯಮ
In-app|ऐप में|ॲपमध्ये|ॲपांत|ಆ್ಯಪ್‌ನಲ್ಲಿ|ಆ್ಯಪ್‌ಡ್
Supporting attachment (optional)|सहायक दस्तावेज़ (वैकल्पिक)|पूरक कागदपत्र (ऐच्छिक)|आदाराचें कागदपत्र (पर्यायी)|ಪೂರಕ ದಾಖಲೆ (ಐಚ್ಛಿಕ)|ಬೆಂಬಲದ ದಾಖಲೆ (ಐಚ್ಛಿಕ)
Upload batch|बैच अपलोड करें|बॅच अपलोड करा|बॅच अपलोड करात|ಬ್ಯಾಚ್ ಅಪ್‌ಲೋಡ್ ಮಾಡಿ|ಬ್ಯಾಚ್ ಅಪ್‌ಲೋಡ್ ಮಲ್ಪುಲೆ
Scan electoral roll PDF|मतदाता सूची PDF स्कैन करें|मतदार यादी PDF स्कॅन करा|मतदार यादी PDF स्कॅन करात|ಮತದಾರರ ಪಟ್ಟಿ PDF ಸ್ಕ್ಯಾನ್ ಮಾಡಿ|ಮತದಾರೆರೆನ ಪಟ್ಟಿ PDF ಸ್ಕ್ಯಾನ್ ಮಲ್ಪುಲೆ
Start local OCR|स्थानीय OCR शुरू करें|स्थानिक OCR सुरू करा|स्थानिक OCR सुरू करात|ಸ್ಥಳೀಯ OCR ಆರಂಭಿಸಿ|ಸ್ಥಳೀಯ OCR ಸುರು ಮಲ್ಪುಲೆ
Ward profiles|वार्ड विवरण|प्रभाग तपशील|प्रभाग तपशील|ವಾರ್ಡ್ ವಿವರಗಳು|ವಾರ್ಡ್ ವಿವರೊಲು
Polling parts|मतदान भाग|मतदान भाग|मतदान भाग|ಮತಗಟ್ಟೆ ಭಾಗಗಳು|ಮತಗಟ್ಟೆ ಬಾಗೊಲು
Resident register|निवासी रजिस्टर|रहिवासी नोंदवही|रहिवासी नोंदवही|ನಿವಾಸಿಗಳ ನೋಂದಣಿ|ನಿವಾಸಿಲೆನ ನೋಂದಣಿ
Read|पढ़ा|वाचले|वाचलां|ಓದಲಾಗಿದೆ|ಓದಿನ
Unread|अपठित|न वाचलेले|वाचूंक ना|ಓದಿಲ್ಲ|ಓದಿಜಿ
Mark as read|पढ़ा हुआ चिह्नित करें|वाचले म्हणून खूण करा|वाचलां अशें खूण करात|ಓದಲಾಗಿದೆ ಎಂದು ಗುರುತಿಸಿ|ಓದಿನ ಅಂತ ಗುರುತು ಮಲ್ಪುಲೆ
Mark all as read|सभी पढ़े हुए चिह्नित करें|सर्व वाचले म्हणून खूण करा|सगळें वाचलां अशें खूण करात|ಎಲ್ಲವನ್ನೂ ಓದಲಾಗಿದೆ ಎಂದು ಗುರುತಿಸಿ|ಮಾತಾ ಓದಿನ ಅಂತ ಗುರುತು ಮಲ್ಪುಲೆ
New notice|नई सूचना|नवीन सूचना|नवी सुचोवणी|ಹೊಸ ಸೂಚನೆ|ಪೊಸ ತೆಲಿಪು
Publish notice|सूचना प्रकाशित करें|सूचना प्रसिद्ध करा|सुचोवणी प्रसिद्ध करात|ಸೂಚನೆ ಪ್ರಕಟಿಸಿ|ತೆಲಿಪು ಪ್ರಕಟ ಮಲ್ಪುಲೆ
Published|प्रकाशित|प्रसिद्ध|प्रसिद्ध|ಪ್ರಕಟಿಸಲಾಗಿದೆ|ಪ್ರಕಟ ಆಯಿನ
Draft|मसौदा|मसुदा|मसुदो|ಕರಡು|ಕರಡು
Scheduled|निर्धारित|नियोजित|थारायिल्लें|ನಿಗದಿಯಾಗಿದೆ|ನಿಗದಿ ಆಯಿನ
Active|सक्रिय|सक्रिय|सक्रीय|ಸಕ್ರಿಯ|ಸಕ್ರಿಯ
Resolved|समाधान हुआ|निकाली|सुटलां|ಪರಿಹರಿಸಲಾಗಿದೆ|ಪರಿಹಾರ ಆಯಿನ
Assigned|सौंपा गया|सोपवले|सोंपयलां|ನಿಯೋಜಿಸಲಾಗಿದೆ|ಒಪ್ಪಯಿನ
Acknowledged|प्राप्ति की पुष्टि|प्राप्ती मान्य|मेळ्ळ्याची नोंद|ಸ್ವೀಕರಿಸಲಾಗಿದೆ|ಸ್ವೀಕಾರ ಆಯಿನ
Closed|बंद|बंद|बंद|ಮುಚ್ಚಲಾಗಿದೆ|ಮುಚ್ಚಿನ
In progress|प्रगति में|प्रगतीत|चालू|ಪ್ರಗತಿಯಲ್ಲಿದೆ|ನಡಪುಂಡು
Approved|स्वीकृत|मंजूर|मंजूर|ಅನುಮೋದಿಸಲಾಗಿದೆ|ಒಪ್ಪಿಗೆ ಆಯಿನ
Verified|सत्यापित|पडताळले|तपासिल्लें|ಪರಿಶೀಲಿಸಲಾಗಿದೆ|ಪರಿಶೀಲನೆ ಆಯಿನ
Needs review|समीक्षा ज़रूरी|पुनरावलोकन आवश्यक|परत तपासणी जाय|ಪರಿಶೀಲನೆ ಅಗತ್ಯ|ಪರಿಶೀಲನೆ ಬೋಡು
Add household|परिवार जोड़ें|कुटुंब जोडा|कुटुंब जोडात|ಕುಟುಂಬ ಸೇರಿಸಿ|ಕುಟುಂಬ ಸೇರಾಲೆ
Link household member|परिवार सदस्य जोड़ें|कुटुंब सदस्य जोडा|कुटुंब सदस्य जोडात|ಕುಟುಂಬ ಸದಸ್ಯರನ್ನು ಜೋಡಿಸಿ|ಕುಟುಂಬದ ಸದಸ್ಯೆರೆನ್ ಸೇರಾಲೆ
Request a household link|परिवार से जुड़ने का अनुरोध|कुटुंब जोडणीची विनंती|कुटुंब जोडपाची विनंती|ಕುಟುಂಬ ಜೋಡಣೆಗೆ ವಿನಂತಿಸಿ|ಕುಟುಂಬ ಸೇರಾವರೆ ಮನವಿ ಮಲ್ಪುಲೆ
Relationship|संबंध|नाते|नातें|ಸಂಬಂಧ|ಸಂಬಂದ
Ward|वार्ड|प्रभाग|प्रभाग|ವಾರ್ಡ್|ವಾರ್ಡ್
Actions|कार्रवाई|कृती|कारवाय|ಕ್ರಮಗಳು|ಕ್ರಮೊಲು
Reference|संदर्भ|संदर्भ|संदर्भ|ಉಲ್ಲೇಖ|ಉಲ್ಲೇಖ
Name|नाम|नाव|नांव|ಹೆಸರು|ಪುದರ್
Member|सदस्य|सदस्य|सदस्य|ಸದಸ್ಯ|ಸದಸ್ಯೆ
Review|समीक्षा|पुनरावलोकन|तपासणी|ಪರಿಶೀಲನೆ|ಪರಿಶೀಲನೆ

Demo|नमूना|प्रात्यक्षिक|नमुनो|ಮಾದರಿ|ಮಾದರಿ
Language|भाषा|भाषा|भास|ಭಾಷೆ|ಬಾಸೆ
Choose…|चुनें…|निवडा…|निवडात…|ಆರಿಸಿ…|ಆಯ್ಕೆ ಮಲ್ಪುಲೆ…
Save draft|मसौदा सहेजें|मसुदा जतन करा|मसुदो जतन करात|ಕರಡು ಉಳಿಸಿ|ಕರಡು ಉಳಿಪುಲೆ
Save preferences|पसंद सहेजें|पसंती जतन करा|पसंती जतन करात|ಆದ್ಯತೆಗಳನ್ನು ಉಳಿಸಿ|ಆದ್ಯತೆಲು ಉಳಿಪುಲೆ
Notification preferences|सूचना प्राथमिकताएँ|सूचना प्राधान्ये|सुचोवण्यांची पसंती|ಅಧಿಸೂಚನೆ ಆದ್ಯತೆಗಳು|ತೆಲಿಪುದ ಆದ್ಯತೆಲು
Edit notice|सूचना संपादित करें|सूचना संपादित करा|सुचोवणी बदलात|ಸೂಚನೆ ತಿದ್ದುಪಡಿ ಮಾಡಿ|ತೆಲಿಪು ತಿದ್ದುಪಡಿ ಮಲ್ಪುಲೆ
Service updates from the MLA and councillor offices.|विधायक और पार्षद कार्यालयों से सेवा अपडेट।|आमदार आणि नगरसेवक कार्यालयांकडून सेवा अद्यतने.|आमदार आनी नगरसेवक कार्यालयांतल्यान सेवेची ताजी म्हायती.|ಶಾಸಕ ಮತ್ತು ನಗರಸಭಾ ಸದಸ್ಯರ ಕಚೇರಿಗಳಿಂದ ಸೇವಾ ಮಾಹಿತಿ.|ಶಾಸಕ ಬೊಕ್ಕ ನಗರಸಭಾ ಸದಸ್ಯೆರೆನ ಕಚೇರಿಡ್ದ್ ಸೇವೆದ ವಿಚಾರ.
Create, schedule and review MLA and councillor office notices.|विधायक और पार्षद कार्यालय की सूचनाएँ बनाएँ, निर्धारित करें और देखें।|आमदार आणि नगरसेवक कार्यालयाच्या सूचना तयार करा, नियोजित करा आणि पहा.|आमदार आनी नगरसेवक कार्यालयाच्यो सुचोवण्यो तयार करात, थारयात आनी पळयात.|ಶಾಸಕ ಮತ್ತು ನಗರಸಭಾ ಕಚೇರಿ ಸೂಚನೆಗಳನ್ನು ರಚಿಸಿ, ನಿಗದಿಪಡಿಸಿ ಮತ್ತು ಪರಿಶೀಲಿಸಿ.|ಶಾಸಕ ಬೊಕ್ಕ ನಗರಸಭಾ ಕಚೇರಿದ ತೆಲಿಪುಲು ತಯಾರ್ ಮಲ್ಪುಲೆ, ನಿಗದಿ ಮಲ್ಪುಲೆ, ತೂಲೆ.
MLA Office|विधायक कार्यालय|आमदार कार्यालय|आमदार कार्यालय|ಶಾಸಕರ ಕಚೇರಿ|ಶಾಸಕೆರೆನ ಕಚೇರಿ
Councillor Office|पार्षद कार्यालय|नगरसेवक कार्यालय|नगरसेवक कार्यालय|ನಗರಸಭಾ ಸದಸ್ಯರ ಕಚೇರಿ|ನಗರಸಭಾ ಸದಸ್ಯೆರೆನ ಕಚೇರಿ
Office|कार्यालय|कार्यालय|कार्यालय|ಕಚೇರಿ|ಕಚೇರಿ
Office hours|कार्यालय समय|कार्यालयाची वेळ|कार्यालयाची वेळ|ಕಚೇರಿ ಸಮಯ|ಕಚೇರಿದ ಸಮಯ
Civic services|नागरिक सेवाएँ|नागरी सेवा|नागरी सेवा|ನಾಗರಿಕ ಸೇವೆಗಳು|ನಾಗರಿಕ ಸೇವೆಲು
Public works|सार्वजनिक कार्य|सार्वजनिक कामे|सार्वजनिक कामां|ಸಾರ್ವಜನಿಕ ಕಾಮಗಾರಿ|ಸಾರ್ವಜನಿಕ ಕಾಮಗಾರಿ
Welfare|कल्याण|कल्याण|कल्याण|ಕಲ್ಯಾಣ|ಕಲ್ಯಾಣ
Community programmes|सामुदायिक कार्यक्रम|समुदाय कार्यक्रम|समाजाचे कार्यक्रम|ಸಮುದಾಯ ಕಾರ್ಯಕ್ರಮಗಳು|ಸಮುದಾಯ ಕಾರ್ಯಕ್ರಮೊಲು
Urgent update|तत्काल सूचना|तातडीची सूचना|तातडीची सुचोवणी|ತುರ್ತು ಮಾಹಿತಿ|ತುರ್ತು ವಿಚಾರ
Audience ward|प्राप्तकर्ता वार्ड|लक्ष्य प्रभाग|संबंदीत प्रभाग|ಗುರಿ ವಾರ್ಡ್|ಗುರಿ ವಾರ್ಡ್
Audience|प्राप्तकर्ता|लाभार्थी गट|लाभार्थी पंगड|ಸ್ವೀಕರಿಸುವವರು|ಪಡಪುನಕುಲು
Publish date|प्रकाशन तिथि|प्रसिद्धी दिनांक|प्रसिद्धी तारीख|ಪ್ರಕಟಣೆ ದಿನಾಂಕ|ಪ್ರಕಟಣೆ ದಿನಾಂಕ
Publish time (IST)|प्रकाशन समय (IST)|प्रसिद्धी वेळ (IST)|प्रसिद्धी वेळ (IST)|ಪ್ರಕಟಣೆ ಸಮಯ (IST)|ಪ್ರಕಟಣೆ ಸಮಯ (IST)
Repeat|दोहराव|पुनरावृत्ती|परत|ಪುನರಾವರ್ತನೆ|ಬೊಕ್ಕ ಮಲ್ಪುನ
Once|एक बार|एकदा|एक फावट|ಒಮ್ಮೆ|ಒರಿ ಸರ್ತಿ
Weekly|साप्ताहिक|साप्ताहिक|साप्ताहीक|ವಾರಕ್ಕೊಮ್ಮೆ|ವಾರೊಗು ಒರಿ ಸರ್ತಿ
Monthly|मासिक|मासिक|मासींक|ತಿಂಗಳಿಗೊಮ್ಮೆ|ತಿಂಗೊಲುಗು ಒರಿ ಸರ್ತಿ
Notice message|सूचना संदेश|सूचना संदेश|सुचोवणी संदेश|ಸೂಚನೆ ಸಂದೇಶ|ತೆಲಿಪುದ ಸಂದೇಶ
Latest service notices|नवीनतम सेवा सूचनाएँ|ताज्या सेवा सूचना|ताज्यो सेवा सुचोवण्यो|ಇತ್ತೀಚಿನ ಸೇವಾ ಸೂಚನೆಗಳು|ಪೊಸ ಸೇವೆದ ತೆಲಿಪುಲು
All notices|सभी सूचनाएँ|सर्व सूचना|सगळ्यो सुचोवण्यो|ಎಲ್ಲ ಸೂಚನೆಗಳು|ಮಾತಾ ತೆಲಿಪುಲು
Household mapping|परिवार मानचित्रण|कुटुंब जोडणी|कुटुंब जोडणी|ಕುಟುಂಬ ಸಂಪರ್ಕ|ಕುಟುಂಬ ಸೇರಾವುಲೆ
Household members|परिवार के सदस्य|कुटुंब सदस्य|कुटुंब वांगडी|ಕುಟುಂಬ ಸದಸ್ಯರು|ಕುಟುಂಬದ ಸದಸ್ಯೆರ್
Household reference|परिवार संदर्भ|कुटुंब संदर्भ|कुटुंब संदर्भ|ಕುಟುಂಬ ಉಲ್ಲೇಖ|ಕುಟುಂಬ ಉಲ್ಲೇಖ
Household label|परिवार का नाम|कुटुंबाचे नाव|कुटुंबाचें नांव|ಕುಟುಂಬದ ಹೆಸರು|ಕುಟುಂಬದ ಪುದರ್
Review membership|सदस्यता की समीक्षा|सदस्यत्व तपासा|वांगडीपण तपासात|ಸದಸ್ಯತ್ವ ಪರಿಶೀಲಿಸಿ|ಸದಸ್ಯತ್ವ ಪರಿಶೀಲಿಸಾಲೆ
My household link requests|मेरे परिवार संबंध अनुरोध|माझ्या कुटुंब जोडणीच्या विनंत्या|म्हज्यो कुटुंब जोडणी विनंत्यो|ನನ್ನ ಕುಟುಂಬ ಜೋಡಣೆ ವಿನಂತಿಗಳು|ಎನ್ನ ಕುಟುಂಬ ಸೇರಾವುನ ಮನವಿಲು
Submit for review|समीक्षा के लिए भेजें|तपासणीसाठी पाठवा|तपासणी खातीर धाडात|ಪರಿಶೀಲನೆಗೆ ಸಲ್ಲಿಸಿ|ಪರಿಶೀಲನೆಗ್ ಕೊರ್ಪುಲೆ
Review note|समीक्षा टिप्पणी|तपासणी नोंद|तपासणी नोंद|ಪರಿಶೀಲನೆ ಟಿಪ್ಪಣಿ|ಪರಿಶೀಲನೆ ಟಿಪ್ಪಣಿ
Electoral roll PDF|मतदाता सूची PDF|मतदार यादी PDF|मतदार यादी PDF|ಮತದಾರರ ಪಟ್ಟಿ PDF|ಮತದಾರೆರೆನ ಪಟ್ಟಿ PDF
Synthetic sample PDF|काल्पनिक नमूना PDF|काल्पनिक नमुना PDF|काल्पनीक नमुनो PDF|ಕಾಲ್ಪನಿಕ ಮಾದರಿ PDF|ಕಲ್ಪಿತ ಮಾದರಿ PDF
Scan synthetic sample|काल्पनिक नमूना स्कैन करें|काल्पनिक नमुना स्कॅन करा|काल्पनीक नमुनो स्कॅन करात|ಕಾಲ್ಪನಿಕ ಮಾದರಿ ಸ್ಕ್ಯಾನ್ ಮಾಡಿ|ಕಲ್ಪಿತ ಮಾದರಿ ಸ್ಕ್ಯಾನ್ ಮಲ್ಪುಲೆ
Review electoral roll extraction|मतदाता सूची की समीक्षा करें|मतदार यादी निष्कर्ष तपासा|मतदार यादीचो निकाल तपासात|ಮತದಾರರ ಪಟ್ಟಿ ಹೊರತೆಗೆದ ಮಾಹಿತಿಯನ್ನು ಪರಿಶೀಲಿಸಿ|ಮತದಾರೆರೆನ ಪಟ್ಟಿ ತಪಾಸಣೆ ಮಲ್ಪುಲೆ
Assembly constituency|विधानसभा क्षेत्र|विधानसभा मतदारसंघ|विधानसभा मतदारसंघ|ವಿಧಾನಸಭಾ ಕ್ಷೇತ್ರ|ವಿಧಾನಸಭಾ ಕ್ಷೇತ್ರ
Polling part number|मतदान भाग संख्या|मतदान भाग क्रमांक|मतदान भाग क्रमांक|ಮತಗಟ್ಟೆ ಭಾಗ ಸಂಖ್ಯೆ|ಮತಗಟ್ಟೆ ಬಾಗದ ಸಂಖ್ಯೆ
Stage verified summary|सत्यापित सारांश समीक्षा के लिए रखें|पडताळलेला सारांश तपासणीसाठी ठेवा|तपासिल्लो सारांश तपासणी खातीर दवरात|ಪರಿಶೀಲಿತ ಸಾರಾಂಶವನ್ನು ಪರಿಶೀಲನೆಗೆ ಇರಿಸಿ|ಪರಿಶೀಲಿತ ಸಾರಾಂಶ ತಪಾಸಣೆಗ್ ದೀಲೆ
Constituency scorecard|निर्वाचन क्षेत्र प्रदर्शन|मतदारसंघ कामगिरी|मतदारसंघ कामगिरी|ಕ್ಷೇತ್ರ ಸಾಧನೆ ವರದಿ|ಕ್ಷೇತ್ರದ ಕೆಲಸದ ವರದಿ
Ward service comparison|वार्ड सेवा तुलना|प्रभाग सेवा तुलना|प्रभाग सेवा तुळा|ವಾರ್ಡ್ ಸೇವೆಗಳ ಹೋಲಿಕೆ|ವಾರ್ಡ್ ಸೇವೆದ ಹೋಲಿಕೆ
Household link review|परिवार संबंध समीक्षा|कुटुंब जोडणी तपासणी|कुटुंब जोडणी तपासणी|ಕುಟುಂಬ ಜೋಡಣೆ ಪರಿಶೀಲನೆ|ಕುಟುಂಬ ಸೇರಾವುನ ಪರಿಶೀಲನೆ
Office notice schedules|कार्यालय सूचना कार्यक्रम|कार्यालय सूचना वेळापत्रक|कार्यालय सुचोवणी वेळापत्रक|ಕಚೇರಿ ಸೂಚನೆ ವೇಳಾಪಟ್ಟಿ|ಕಚೇರಿದ ತೆಲಿಪುದ ವೇಳಾಪಟ್ಟಿ
My request statement|मेरे अनुरोधों का विवरण|माझ्या विनंत्यांचा तपशील|म्हज्या विनंत्यांचो तपशील|ನನ್ನ ವಿನಂತಿಗಳ ವಿವರ|ಎನ್ನ ಮನವಿಲೆನ ವಿವರ
My appointment statement|मेरी मुलाकातों का विवरण|माझ्या भेटींचा तपशील|म्हज्या भेटींचो तपशील|ನನ್ನ ಭೇಟಿಗಳ ವಿವರ|ಎನ್ನ ಭೇಟಿಲೆನ ವಿವರ
Public works summaries|सार्वजनिक कार्य सारांश|सार्वजनिक कामांचा सारांश|सार्वजनिक कामांचो सारांश|ಸಾರ್ವಜನಿಕ ಕಾಮಗಾರಿಗಳ ಸಾರಾಂಶ|ಸಾರ್ವಜನಿಕ ಕಾಮಗಾರಿದ ಸಾರಾಂಶ
Source reconciliation|डेटा स्रोत मिलान|डेटा स्रोत जुळवणी|म्हायती स्रोत जुळोवणी|ದತ್ತಾಂಶ ಮೂಲಗಳ ಹೋಲಿಕೆ|ದತ್ತಾಂಶ ಮೂಲೊಲೆನ ಹೋಲಿಕೆ
Constituency services|निर्वाचन क्षेत्र सेवाएँ|मतदारसंघ सेवा|मतदारसंघ सेवा|ಕ್ಷೇತ್ರ ಸೇವೆಗಳು|ಕ್ಷೇತ್ರ ಸೇವೆಲು
Book office assistance|कार्यालय सहायता बुक करें|कार्यालय मदतीची भेट ठरवा|कार्यालय मदतीची भेट थारयात|ಕಚೇರಿ ಸಹಾಯ ಕಾಯ್ದಿರಿಸಿ|ಕಚೇರಿ ಸಹಾಯ ಬುಕ್ ಮಲ್ಪುಲೆ
Find a welfare scheme|कल्याण योजना खोजें|कल्याणकारी योजना शोधा|कल्याण येवजण सोदात|ಕಲ್ಯಾಣ ಯೋಜನೆ ಹುಡುಕಿ|ಕಲ್ಯಾಣ ಯೋಜನೆ ನಾಡುಲೆ
Development in your wards|आपके वार्डों में विकास|आपल्या प्रभागांतील विकास|तुमच्या प्रभागांनी उदरगत|ನಿಮ್ಮ ವಾರ್ಡ್‌ಗಳ ಅಭಿವೃದ್ಧಿ|ನಿಕ್ಲೆನ ವಾರ್ಡ್‌ಲೆಡ್ ಅಭಿವೃದ್ಧಿ
All works|सभी कार्य|सर्व कामे|सगळीं कामां|ಎಲ್ಲ ಕಾಮಗಾರಿಗಳು|ಮಾತಾ ಕಾಮಗಾರಿಲು
Contact the office|कार्यालय से संपर्क करें|कार्यालयाशी संपर्क साधा|कार्यालयाक संपर्क करात|ಕಚೇರಿಯನ್ನು ಸಂಪರ್ಕಿಸಿ|ಕಚೇರಿಗ್ ಸಂಪರ್ಕ ಮಲ್ಪುಲೆ
Download public reports|सार्वजनिक रिपोर्ट डाउनलोड करें|सार्वजनिक अहवाल डाउनलोड करा|सार्वजनिक अहवाल डाउनलोड करात|ಸಾರ್ವಜನಿಕ ವರದಿಗಳನ್ನು ಡೌನ್‌ಲೋಡ್ ಮಾಡಿ|ಸಾರ್ವಜನಿಕ ವರದಿಲು ಡೌನ್‌ಲೋಡ್ ಮಲ್ಪುಲೆ

Local facilities & institutions|स्थानीय सुविधाएँ और संस्थाएँ|स्थानिक सुविधा आणि संस्था|थळाव्यो सुविधा आनी संस्था|ಸ್ಥಳೀಯ ಸೌಲಭ್ಯಗಳು ಮತ್ತು ಸಂಸ್ಥೆಗಳು|ಊರುದ ಸೌಲಭ್ಯೊಲು ಬೊಕ್ಕ ಸಂಸ್ಥೆಲು
Work updates|कार्य प्रगति|कामाची प्रगती|कामाची प्रगती|ಕಾಮಗಾರಿ ಪ್ರಗತಿ|ಕಾಮಗಾರಿ ಪ್ರಗತಿ
Family and household connections|परिवार और घरेलू संबंध|कुटुंब आणि घरातील नाती|कुटुंब आनी घरांतली नातीं|ಕುಟುಂಬ ಮತ್ತು ಮನೆಯ ಸಂಬಂಧಗಳು|ಕುಟುಂಬ ಬೊಕ್ಕ ಇಲ್ಲದ ಸಂಬಂಧೊಲು
Citizen profile|नागरिक प्रोफ़ाइल|नागरिक प्रोफाइल|नागरीक प्रोफायल|ನಾಗರಿಕ ವಿವರ|ನಾಗರಿಕೆರೆನ ವಿವರ
Identity verification|पहचान सत्यापन|ओळख पडताळणी|वळख तपासणी|ಗುರುತು ಪರಿಶೀಲನೆ|ಗುರುತು ತಪಾಸಣೆ
`.trim();
const map=Object.fromEntries((bank+'\n'+operationsLanguage).split('\n').map(row=>{const [key,...values]=row.split('|');return [key,values];}));
const codes=['hi','mr','kok','kn','tcy'];
const KEY='jan360-language';
let active='en';
try{const lang=localStorage.getItem(KEY);if(languages[lang])active=lang;}catch{}
function currentLanguage(){return active;}
function setLanguage(lang){
 if(!languages[lang])return;
 active=lang;
 try{localStorage.setItem(KEY,lang);}catch{}
}
function tr(value){
 const n=codes.indexOf(active);
 if(n<0)return value;
 if(map[value])return map[value][n]?.trim()||value;
 if(value.endsWith(' (optional)')){
  const base=value.slice(0,-11);
  if(map[base])return tr(base)+' '+tr('(optional)');
 }
 const action=value.match(/^(View|Add|Edit|Review|Delete|Update|Open|Save) (.+)$/);
 if(action&&map[action[1]])return tr(action[1])+' '+(map[action[2]]?tr(action[2]):action[2]);
 return value;
}
function languageControl(){
 return `<select data-language aria-label="${tr('Choose language')}">${Object.entries(languages).map(([code,name])=>`<option lang="${code==='tcy'?'tcy-Knda':code}" value="${code}" ${active===code?'selected':''}>${name}</option>`).join('')}</select>`;
}
function applyLanguage(root){
 document.documentElement.lang=active==='tcy'?'tcy-Knda':active==='kok'?'kok-Deva':active;
 if(active==='en')return;
 const walk=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);
 let node;
 while(node=walk.nextNode()){
  if(node.parentElement?.closest('[data-no-translation],script,style'))continue;
  const v=node.textContent;
  const trimmed=v.trim();
  if(trimmed){const localized=tr(trimmed);if(localized!==trimmed)node.textContent=v.replace(trimmed,localized);}
 }
 for(const el of root.querySelectorAll('[aria-label],[title],[placeholder]')){
  for(const attr of ['aria-label','title','placeholder'])if(el.hasAttribute(attr)){const v=el.getAttribute(attr);el.setAttribute(attr,tr(v));}
 }
}

result = {languages,currentLanguage,setLanguage,tr,languageControl,applyLanguage};
ready = true;
return result;
};
})();
portableModules["access.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const roles={
 representative:{title:'Representative',mode:'command',issuer:'MLA Office'},
 councillor:{title:'Councillor',mode:'command',issuer:'Councillor Office'},
 supervisor:{title:'Office Supervisor',mode:'office',issuer:'MLA Office'},
 case:{title:'Case Officer',mode:'office',issuer:'MLA Office',menus:['home','cases','assistance','geography','people','directory','staff','blood','jobs','work-profile','appointments','projects','work-updates','tasks','documents','impact','reports']},
 steward:{title:'Data Steward',mode:'office',issuer:'MLA Office',menus:['home','imports','geography','population','people','households','directory','staff','work-profile','reports']},
 field:{title:'Field Coordinator',mode:'field',issuer:'Field Office'},
 citizen:{title:'Citizen',mode:'citizen',issuer:''},
 party:{title:'Party Administrator',mode:'office',issuer:'',menus:['organisation']},
 platform:{title:'Platform Administrator',mode:'admin',issuer:''}
};
const demos={username:'demo',password:'JanConnect360'};
const key='jan360-demo-access';
function signedInRole(){
 try{const id=sessionStorage.getItem(key)||localStorage.getItem(key);return roles[id]?id:'';}catch{return '';}
}
function beginRole(id,remember){
 if(!roles[id])throw Error('Choose a valid demo role.');
 sessionStorage.setItem(key,id);
 if(remember)localStorage.setItem(key,id);else localStorage.removeItem(key);
}
function endRole(){
 sessionStorage.removeItem(key);
 localStorage.removeItem(key);
}

result = {roles,demos,signedInRole,beginRole,endRole};
ready = true;
return result;
};
})();
portableModules["civic.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const {localities} = portableModules["data.js"]();
const {resident,residents,wards} = portableModules["constituency.js"]();

const relationships=['Household reference member','Partner / spouse','Child','Parent / guardian','Sibling','Grandparent','Other relative','Other household member'];
const people=['RES-000001','RES-000002','RES-000003','RES-000004'];
const demoResident=people[0];
function sampleConnections(m){
 if(m.length!==4)return [];
 const ids=m.map(x=>x.residentId);
 return [[0,1,'Partner / spouse','Partner / spouse'],[0,2,'Parent','Child'],[1,2,'Parent','Child'],[0,3,'Parent','Child'],[2,3,'Sibling','Sibling']].map(([a,b,relation,inverse])=>({from:ids[a],to:ids[b],relation,inverse,status:'Verified',date:'2026-11-20'}));
}
const initialHouseholds=[
 {id:'H-01-0001',title:'Town Centre household 0001',locality:localities[0],landmark:'Town Centre service lane',serviceNote:'Demo household verified at a service appointment.',status:'Verified',members:people.map((residentId,i)=>({residentId,relation:relationships[i?i===1?1:2:0],status:'Verified',consent:true,date:'2026-11-20'}))},
 {id:'H-02-0001',title:'Riverside household 0001',locality:localities[1],landmark:'Riverside community hall',serviceNote:'Sample family association under review.',status:'Needs review',members:[]}
];
const initialNotices=[
 {id:'OFF-301',title:'Janata Darbar and constituency helpdesk',issuer:'MLA Office',category:'Office hours',status:'Published',language:'en',audience:'All wards',start:'2026-12-20',time:'09:00',repeat:'Weekly',end:'',message:'The office helpdesk takes service requests and documents for Janata Darbar. Use Appointments to request a slot.',variants:{hi:{title:'जनता दरबार और क्षेत्र सहायता केंद्र',message:'कार्यालय सहायता केंद्र अनुरोध और दस्तावेज़ स्वीकार करता है। समय लेने के लिए मुलाकातें खोलें।'},mr:{title:'जनता दरबार आणि मतदारसंघ मदत केंद्र',message:'मदत केंद्र विनंत्या आणि कागदपत्रे स्वीकारते. वेळ घेण्यासाठी भेटी उघडा.'},kok:{title:'जनता दरबार आनी मतदारसंघ मदत केंद्र',message:'मदत केंद्र विनंत्यो आनी कागदपत्रां घेता. वेळ मेळोवपाक भेटी उगडात.'},kn:{title:'ಜನತಾ ದರ್ಬಾರ್ ಮತ್ತು ಕ್ಷೇತ್ರ ಸಹಾಯ ಕೇಂದ್ರ',message:'ಸಹಾಯ ಕೇಂದ್ರ ವಿನಂತಿ ಮತ್ತು ದಾಖಲೆಗಳನ್ನು ಸ್ವೀಕರಿಸುತ್ತದೆ. ಸಮಯ ಕಾಯ್ದಿರಿಸಲು ನೇಮಕಾತಿ ತೆರೆಯಿರಿ.'},tcy:{title:'ಜನತಾ ದರ್ಬಾರ್ ಬೊಕ್ಕ ಕ್ಷೇತ್ರ ಸಹಾಯ ಕೇಂದ್ರ',message:'ಸಹಾಯ ಕೇಂದ್ರ ಮನವಿ ಬೊಕ್ಕ ದಾಖಲೆ ತಗೊನುಂಡು. ಸಮಯ ಬುಕ್ ಮಲ್ಪರೆ ಭೇಟಿಲು ತಿರಪುಲೆ.'}}},
 {id:'OFF-302',title:'Riverside water supply inspection',issuer:'Councillor Office',category:'Civic services',status:'Published',language:'en',audience:localities[1],start:'2026-12-24',time:'09:00',repeat:'Once',end:'',message:'The ward team will check water distribution near the Riverside service lane. You can report a related issue through Requests.'},
 {id:'OFF-303',title:'Senior assistance document clinic',issuer:'Councillor Office',category:'Welfare',status:'Published',language:'en',audience:'All wards',start:'2026-12-25',time:'09:00',repeat:'Monthly',end:'',message:'Visit the service desk for guidance on senior assistance forms and supporting documents.'},
 {id:'OFF-304',title:'Community hall noticeboard maintenance',issuer:'MLA Office',category:'Public works',status:'Scheduled',language:'en',audience:'All wards',start:'2027-01-05',time:'10:00',repeat:'Once',end:'',message:'Updates for the community hall will be posted on the public website.'}
];
function layerCivic(data){
 data.households??=structuredClone(initialHouseholds);
 const first=data.households.find(h=>h.id==='H-01-0001'&&h.serviceNote==='Demo household verified at a service appointment.');
 if(first&&!first.connections&&first.members.length>=4)first.connections=sampleConnections(first.members.slice(0,4));
 const idx=data.households.findIndex(h=>h.id==='H-02-0001'&&!h.members.length&&h.serviceNote==='Sample family association under review.');
 if(idx>=0)data.households[idx]=modelHousehold('H-02-0001');
 data.householdRequests??=[];
 data.officeNotices??=structuredClone(initialNotices);
 data.readNotices??={};
 data.notificationProfile??={ward:localities[0],issuers:['MLA Office','Councillor Office'],categories:[]};
 return data;
}
function modelHousehold(id){
 const m=id?.match(/^H-(\d{2})-(\d{4})$/);
 if(!m)return null;
 const w=wards[Number(m[1])-1],index=Number(m[2]);
 if(!w||index<1||index>w.households)return null;
 const members=residents(w.name,id).map((n,i)=>({residentId:resident(n).id,relation:relationships[i<2?i:2],status:'Verified',consent:true,date:'2026-11-20'}));
 return {id,title:'Family household '+m[2]+' · '+w.name.split(' · ')[1],locality:w.name,landmark:w.name.split(' · ')[1]+' service lane',serviceNote:'Fictional family and verified memberships for the walkthrough.',status:'Verified',members,connections:sampleConnections(members)};
}
function normalResident(id){
 const m=id?.trim().toUpperCase().match(/^(?:RES[- ]*)?(\d{1,6})$/);
 return m?resident(Number(m[1])):null;
}
function latestOccurrence(r,at=new Date()){
 if(r.archived||!['Published','Scheduled'].includes(r.status))return null;
 const start=new Date(r.start+'T'+(r.time||'09:00')+':00+05:30');
 if(!Number.isFinite(+start)||start>at)return null;
 const end=r.end?new Date(r.end+'T23:59:59+05:30'):null;
 const ceiling=end&&end<at?end:at;
 if(ceiling<start)return null;
 let occurrence=start;
 if(r.repeat==='Weekly'){
  const week=7*86400000;
  occurrence=new Date(+start+Math.floor((ceiling-start)/week)*week);
 }else if(r.repeat==='Monthly'){
  const ist=330*60000;
  const localStart=new Date(+start+ist),localCeiling=new Date(+ceiling+ist);
  const day=localStart.getUTCDate();
  const month=(localCeiling.getUTCFullYear()-localStart.getUTCFullYear())*12+(localCeiling.getUTCMonth()-localStart.getUTCMonth());
  function inMonth(offset){
   const first=new Date(Date.UTC(localStart.getUTCFullYear(),localStart.getUTCMonth()+offset,1,localStart.getUTCHours(),localStart.getUTCMinutes()));
   const last=new Date(Date.UTC(first.getUTCFullYear(),first.getUTCMonth()+1,0)).getUTCDate();
   first.setUTCDate(Math.min(day,last));
   return new Date(+first-ist);
  }
  occurrence=inMonth(month);
  if(occurrence>ceiling)occurrence=inMonth(month-1);
 }
 return occurrence<=ceiling&&occurrence>=start?occurrence.toISOString():null;
}
function noticeFeed(data,{publicOnly=false,at=new Date(),ward}={}){
 const scope=ward||data.notificationProfile.ward;
 return data.officeNotices.flatMap(r=>{
  if(r.audience!=='All wards'&&(publicOnly&&!ward||r.audience!==scope))return [];
  if(!publicOnly&&(!data.notificationProfile.issuers.includes(r.issuer)||(data.notificationProfile.categories.length&&!data.notificationProfile.categories.includes(r.category))))return [];
  const event=latestOccurrence(r,at);
  return event?[{...r,event,key:r.id+'@'+event}]:[];
 }).sort((a,b)=>b.event.localeCompare(a.event));
}
function noticeCopy(notice,lang){
 return notice.variants?.[lang]||{title:notice.title,message:notice.message};
}

result = {relationships,demoResident,initialHouseholds,initialNotices,layerCivic,modelHousehold,normalResident,latestOccurrence,noticeFeed,noticeCopy};
ready = true;
return result;
};
})();
portableModules["outputs.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const {publicProjectView} = portableModules["operations.js"]();
const {wards,pollingParts,number,briefingDate} = portableModules["constituency.js"]();
const reportSets={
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
function reportFor(key,d,f={}){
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
function csvFile(name,columns,rows){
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
function makePdf({title,subtitle='',columns,rows,description='',metrics=[]}){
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
function pdfFile(filename,document){
 download(new Blob([makePdf(document)],{type:'application/pdf'}),filename+'.pdf');
}

result = {reportSets,reportFor,csvFile,makePdf,pdfFile};
ready = true;
return result;
};
})();
portableModules["import.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
function csv(text){
 const rows=[]; let row=[], field='', quote=false;
 for(let i=0;i<text.length;i++){
  const c=text[i];
  if(c==='"'){if(quote&&text[i+1]==='"'){field+='"';i++;}else quote=!quote;}
  else if(c===','&&!quote){row.push(field);field='';}
  else if(c==='\n'&&!quote){row.push(field.trimEnd());rows.push(row);row=[];field='';}
  else field+=c;
 }
 if(quote) throw Error('A CSV cell has an unclosed quote.');
 if(field||row.length){row.push(field.trimEnd());rows.push(row);}
 return rows;
}
async function xlsx(file){
 const bytes=new Uint8Array(await file.arrayBuffer()), view=new DataView(bytes.buffer), str=new TextDecoder();
 let end=bytes.length-22;
 while(end>=Math.max(0,bytes.length-65557)&&view.getUint32(end,true)!==0x06054b50)end--;
 if(end<Math.max(0,bytes.length-65557))throw Error('This Excel workbook cannot be read.');
 const count=view.getUint16(end+10,true), files=new Map();
 for(let i=0,p=view.getUint32(end+16,true);i<count;i++){
  if(view.getUint32(p,true)!==0x02014b50)throw Error('The Excel archive is incomplete.');
  const n=view.getUint16(p+28,true), name=str.decode(bytes.slice(p+46,p+46+n));
  files.set(name,{c:view.getUint32(p+20,true),size:view.getUint32(p+24,true),p:view.getUint32(p+42,true),m:view.getUint16(p+10,true)});
  p+=46+n+view.getUint16(p+30,true)+view.getUint16(p+32,true);
 }
 async function xml(path){
  const f=files.get(path);
  if(!f)return null;
  if(f.size>1500000)throw Error('The worksheet is too large for the prototype.');
  const p=f.p+30+view.getUint16(f.p+26,true)+view.getUint16(f.p+28,true);
  const payload=bytes.slice(p,p+f.c);
  const result=f.m===0?payload:await new Response(new Blob([payload]).stream().pipeThrough(new DecompressionStream('deflate-raw'))).arrayBuffer();
  return new DOMParser().parseFromString(str.decode(result),'application/xml');
 }
 const strings=[...(await xml('xl/sharedStrings.xml'))?.getElementsByTagNameNS('*','si')||[]].map(n=>[...n.getElementsByTagNameNS('*','t')].map(t=>t.textContent).join(''));
 const name=[...files.keys()].find(k=>/^xl\/worksheets\/sheet\d+\.xml$/.test(k));
 if(!name)throw Error('The Excel workbook needs a worksheet.');
 const sheet=await xml(name);
 return [...sheet.getElementsByTagNameNS('*','row')].map(row=>{
  const vals=[];
  for(const cell of row.getElementsByTagNameNS('*','c')){
   const ref=(cell.getAttribute('r')||'A').match(/^[A-Z]+/)?.[0]||'A';
   const col=[...ref].reduce((v,c)=>v*26+c.charCodeAt(0)-64,0)-1;
   const v=cell.getElementsByTagNameNS('*','v')[0]?.textContent||'';
   vals[col]=cell.getAttribute('t')==='s'?strings[Number(v)]:cell.getAttribute('t')==='inlineStr'?[...cell.getElementsByTagNameNS('*','t')].map(t=>t.textContent).join(''):v;
  }
  return vals;
 });
}
async function readBatch(file){
 if(file.size>2*1024*1024)throw Error('Choose a sample file smaller than 2 MB.');
 const suffix=file.name.split('.').pop().toLowerCase();
 if(suffix==='pdf'){
  if(!(await file.slice(0,5).text()).startsWith('%PDF-'))throw Error('This file is not a PDF.');
  return {manual:true,rows:[]};
 }
 if(!['csv','xlsx'].includes(suffix))throw Error('Choose a CSV, XLSX or PDF file.');
 const raw=suffix==='csv'?csv((await file.text()).replace(/^\uFEFF/,'')):await xlsx(file);
 const [headers=[],...body]=raw;
 const idx=headers.map(s=>String(s||'').trim().toLowerCase());
 const a=idx.indexOf('reference'),b=idx.indexOf('value');
 if(a<0||b<0)throw Error('Add Reference and Value column headers or use the sample template.');
 const rows=body.filter(r=>r.some(x=>String(x||'').trim())).map(r=>({ref:String(r[a]||'').trim().slice(0,100),value:String(r[b]||'').trim().slice(0,300)}));
 if(!rows.length||rows.length>250)throw Error('Include between 1 and 250 rows in the sample batch.');
 return {manual:false,rows};
}

result = {readBatch};
ready = true;
return result;
};
})();
portableModules["ui.js"] = (() => {
let result, ready = false;
return () => {
if (ready) return result;
const {demoStaff,donorGroups,aidStates,jobsStates,applicationStates,workKinds,types,layerCommunity} = portableModules["community.js"]();
const {taskMarkup,editorActions} = portableModules["task-editor.js"]();
const {faqApps,faqCategories,initialFaqs,mlaSteps,supportedModules,youtubeId} = portableModules["media-help.js"]();
const {genders,bloodGroups,idStatus,familyRelations,maskEpic,maskAadhaar,completedAge,ageBand,profileFields,fitPhoto} = portableModules["citizen-profile.js"]();
const {demoWorkspaces,demoCitizen,personRef,layerOps,stages,schemeTypes,teamTypes,levels,teamRoles,serviceMetrics,publicProjectView} = portableModules["operations.js"]();
const {currentWorkspace,signInPath,roleMap,workspaceApi} = portableModules["private-workspace.js"]();
const {languages,currentLanguage,setLanguage,tr,languageControl,applyLanguage} = portableModules["language.js"]();
const {roles,demos,signedInRole,beginRole,endRole} = portableModules["access.js"]();
const {layerCivic,relationships,noticeFeed,noticeCopy,modelHousehold,demoResident,normalResident} = portableModules["civic.js"]();
const {wards, pollingParts, totalPopulation, totalHouseholds, totalElectors, number, briefingDate, resident, residents, openDemo, changesOnly} = portableModules["constituency.js"]();
const {reportSets, reportFor, pdfFile, csvFile} = portableModules["outputs.js"]();
const {apps,modules,localities,categories,channels,sources,seed,statuses,labels,owners} = portableModules["data.js"]();
const {readBatch} = portableModules["import.js"]();

const paths={
 home:'m3 10 9-7 9 7v10H3z M9 20v-6h6v6',chart:'M3 3v18h18 M7 15v2m5-7v7m5-12v12',
 office:'M3 20h18M5 20V8h14v12M3 8l9-5 9 5M9 10v6m6-6v6',pin:'M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1 1 16 0z M15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
 people:'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m16-6a4 4 0 0 1 4 4v2M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zm4-4a4 4 0 0 1 0 8',
 globe:'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM2 12h20M12 2c6 5 6 15 0 20-6-5-6-15 0-20z',
 shield:'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z M8 12l3 3 5-6',
 case:'M5 3h14v14H9l-4 4z M8 8h8m-8 4h6',database:'M4 6a8 3 0 1 0 16 0A8 3 0 1 0 4 6v12a8 3 0 0 0 16 0V6M4 12a8 3 0 0 0 16 0',
 map:'m3 5 6-2 6 2 6-2v16l-6 2-6-2-6 2z M9 3v16m6-14v16',
 calendar:'M4 5h16v16H4z M4 10h16M8 2v6m8-6v6 M8 14h2m4 0h2m-8 3h2',
 heart:'M20.8 5.6c-2.5-2.5-6.4-1.9-8.8 1-2.4-2.9-6.3-3.5-8.8-1-2 2-2 5.4.2 7.7L12 21l8.6-7.7c2.2-2.3 2.2-5.7.2-7.7z',
 check:'M4 4h16v16H4z M7 12l3 3 6-6',file:'M5 2h9l5 5v15H5z M14 2v6h5M8 12h8m-8 4h8',
 send:'m22 2-7 20-4-9-9-4z M22 2 11 13',spark:'M12 2l2.4 7.6L22 12l-7.6 2.4L12 22l-2.4-7.6L2 12l7.6-2.4z',
 clock:'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z M12 6v6l4 2',
 view:'M2 12s4-6 10-6 10 6 10 6-4 6-10 6-10-6-10-6z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0z',
 edit:'m4 15-1 6 6-1L21 8l-5-5z M13 6l5 5',plus:'M12 5v14M5 12h14',info:'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z M12 11v6m0-10v.02',
 sync:'M20 7a9 9 0 0 0-15 2M20 2v6h-6 M4 17a9 9 0 0 0 15-2M4 22v-6h6',
 upload:'M12 16V3m-5 5 5-5 5 5M4 17v4h16v-4',download:'M12 3v13m-5-5 5 5 5-5M4 17v4h16v-4',
 trash:'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 10v7m4-7v7',
 bell:'M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4',
 family:'M3 11l9-8 9 8v10H3z M9 10h6m-3 0v7m-4 0h8',
 history:'M3 10a9 9 0 1 1 1 8M3 4v6h6m3-4v6l4 2',
 portfolio:'M4 7h7l2 2h7v12H4zM5 4h12',
 logout:'M10 4H5v16h5m5-12 5 4-5 4m-7-4h12',
 staff:'M5 5h14v14H5z M15 9h2m-2 4h2M11 9a2 2 0 1 1-4 0 2 2 0 0 1 4 0zM6 16c0-4 6-4 6 0',
 users:'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m14-18a4 4 0 0 1 0 8m6 10v-2a4 4 0 0 0-3-4M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z',
 briefcase:'M3 7h18v13H3zM9 7V4h6v3M3 12l9 3 9-3M12 13v4',
 blood:'M12 2c-1 3-7 9-7 13a7 7 0 0 0 14 0c0-4-6-10-7-13z M12 12v6m-3-3h6',
 badge:'M9 3h6l3 4v7l-6 5-6-5V7zM9 11l2 2 4-4',
 building:'M5 21V3h10v18m0-11h4v11M3 21h18M8 7h4m-4 4h4m-4 4h4',
 archive:'M3 4h18v4H3zm2 4v12h14V8m-9 4h4',
 task:'M7 4h10v16H7m0-16H4v16h3m3-11 2 2 3-3m-5 7h5',
 table:'M3 4h18v16H3zM3 9h18M9 9v11m6-11v11',
 mapPin:'M12 22s6-6 6-13a6 6 0 1 0-12 0c0 7 6 13 6 13z M10 9a2 2 0 1 0 4 0 2 2 0 1 0-4 0z',
 share:'M7 12h10m-9-1 8-5m-8 7 8 5M7 12a2 2 0 1 0-4 0 2 2 0 1 0 4 0zm14-7a2 2 0 1 0-4 0 2 2 0 1 0 4 0zm0 14a2 2 0 1 0-4 0 2 2 0 1 0 4 0z',
 landmark:'M3 20h18M5 16h14M6 16V8m6 8V8m6 8V8M3 8h18l-9-5z',
 footprint:'M3 19h18M5 13l4-5 4 3 5-7M5 16h2m4-2h2m4-3h2',
 trophy:'M7 4h10v5a5 5 0 0 1-10 0zM7 6H3v2a4 4 0 0 0 4 4m10-6h4v2a4 4 0 0 1-4 4m-5 2v5m-4 1h8',
 settings:'M4 7h16M4 17h16m-11-12v4m6 6v4',
 speech:'M4 5h16v11H9l-5 4zm4 4h8m-8 3h4',
 compass:'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zm3-13-2 4-4 2 2-4z',
 casecheck:'M5 4h14v16H5zm4 8 2 2 4-4',
 grid:'M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z'
};
const icon=(i)=>`<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="${paths[i]||paths.file}"></path></svg>`;
const e=(x='')=>String(x??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const mode=location.pathname.split('/')[1];
const app=apps[mode];
const isCitizen=mode==='citizen'||mode==='public';
const appEl=document.querySelector('#app');
const readStorage=(key)=>{try{return JSON.parse(localStorage.getItem(key));}catch{return null;}};
const demoScopeKey='jan360-demo-constituency';
const sessionWorkspace=()=>{try{return sessionStorage.getItem(demoScopeKey)||localStorage.getItem(demoScopeKey);}catch{return '';}};
for(const x of readStorage('jan360-mla-config-demo-v1')||[])if(x?.custom&&typeof x.id==='string'&&x.id.startsWith('mla-demo-'))demoWorkspaces[x.id]=x;
const demoWorkspace=Object.hasOwn(demoWorkspaces,sessionWorkspace())?sessionWorkspace():'sankhali';
const DB=demoWorkspace==='sankhali'?'jan360-demo-v2':'jan360-saas-demo-'+demoWorkspace;
const chooseDemo=(key,remember)=>{
 if(!Object.hasOwn(demoWorkspaces,key))return;
 sessionStorage.setItem(demoScopeKey,key);
 if(remember)localStorage.setItem(demoScopeKey,key);else localStorage.removeItem(demoScopeKey);
};
function openScoped(saved){
 if(demoWorkspaces[demoWorkspace]?.custom)return saved?.scopedSnapshot||blankData();
 if(demoWorkspace==='riverside'&&saved?.scopedSnapshot)return layerOps(layerCivic(saved.scopedSnapshot),{workspace:demoWorkspace});
 const d=layerCivic(openDemo(saved,demoWorkspace==='sankhali'?readStorage('jan360-demo-v1'):null));
 if(demoWorkspace==='riverside'&&!saved){
  for(const key of ['cases','projects','programmes','appointments','tasks','visits','documents','directory','batches','campaigns','audit']){
   const selected=d[key].filter((_,i)=>i>6&&i%4===0);
   d[key]=selected.map((x,i)=>({...x,id:'RV-'+(x.id||key+'-'+i),title:x.title.replace(/Sanquelim/gi,'Riverside')}));
  }
  d.households=[];d.officeNotices=[];d.householdRequests=[];
 }
 return layerOps(d,{workspace:demoWorkspace});
}
let data=layerCommunity(openScoped(readStorage(DB)),{privateSpace:!!demoWorkspaces[demoWorkspace]?.custom});
let loginRole=signedInRole();
const roleMenus=()=>{
 const base=app?.nav.filter(m=>!roles[loginRole]?.menus||roles[loginRole].menus.includes(m))||[];
 const enabled=(currentWorkspace?privateMeta:demoWorkspaces[demoWorkspace])?.modules;
 const groups={people:'Citizen records',households:'Citizen records',cases:'Requests',assistance:'Scheme assistance',schemes:'Scheme assistance',projects:'Development works','work-updates':'Development works',programmes:'Programmes',notifications:'Notifications',outreach:'Notifications',delivery:'Notifications',blood:'Citizen records',jobs:'Scheme assistance','work-profile':'Citizen records',impact:'Reports',reports:'Reports'};
 return [...base.filter(m=>(!currentWorkspace||!['population','tenants'].includes(m))&&(!enabled||!groups[m]||enabled.includes(groups[m]))),'faq'];
};
let rollDraft=null;
let rollShowFields=false;
let toast='';
const filters={};
const selectedCases=new Set();
const exportSets=new Map();
const persist=()=>{if(currentWorkspace){persistPrivate();return;}try{localStorage.setItem(DB,JSON.stringify((demoWorkspace==='riverside'||demoWorkspaces[demoWorkspace]?.custom)?{scopedSnapshot:data}:changesOnly(data)));}catch{}};
const now=()=>new Date().toISOString();
const today=()=>new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Kolkata',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
const format=(s)=>s?new Date(s.includes('T')?s:s+'T00:00:00+05:30').toLocaleDateString(({en:'en-IN',hi:'hi-IN',mr:'mr-IN',kok:'kok-IN',kn:'kn-IN',tcy:'kn-IN'})[currentLanguage()]||'en-IN',{timeZone:'Asia/Kolkata',day:'numeric',month:'short',year:'numeric'}):'—';
const audit=(title,detail)=>loginRole==='party'?undefined:data.audit.unshift({title,detail,date:now(),actor:app?.type||'Demo'});
const uid=(prefix)=>prefix+'-'+Date.now().toString(36).toUpperCase();
const route=(m='home',a='',id='')=>'#/'+[m,a,id].filter(Boolean).map(encodeURIComponent).join('/');
const go=(m,a,id,msg='')=>{toast=msg;persist();const hash=route(m,a,id);if(location.hash===hash) render();else location.hash=hash;};
const current=()=>location.hash.slice(2).split('/').map(s=>{try{return decodeURIComponent(s);}catch{return '';}}).filter(Boolean);
const button=(label,href,i='plus',variant='')=>`<a class="btn ${variant}" href="${href}">${icon(i)}${e(label)}</a>`;
const act=(label,href,i)=>`<a class="iconbtn" href="${href}" aria-label="${e(label)}" title="${e(label)}">${icon(i)}</a>`;
const submit=(label,i='check')=>`<button class="btn primary" type="submit">${icon(i)}${e(label)}</button>`;
const cancel=(m)=>button('Cancel',route(m),'home');
const pill=(s)=>`<span class="pill ${/Approved|Resolved|Completed|Verified|Published|Enabled|delivery|Closed/.test(s)?'good':/Review|Draft|Assigned|Verification|Referred|Limited/.test(s)?'warn':/Rejected|Deceased|Blocked/.test(s)?'bad':''}">${e(s)}</span>`;
const brand=()=>`<a class="brand" data-no-translation href="/" aria-label="InfiJanConnect360 prototype home"><img src="/assets/jan-logo.webp" alt="InfiJanConnect360"></a>`;
const bannerGroup=(menu)=>['people','population','geography','households','directory'].includes(menu)?'register':['assistance','programmes','schemes','services','blood'].includes(menu)?'welfare':['projects','work-updates','visits','tasks','roadmap','jobs','work-profile'].includes(menu)?'field':'office';
const title=(name,desc='',action='')=>`<div class="title page-banner row between" data-scene="${bannerGroup(current()[0])}"><div><div class="overline">${e(app?.type||'Interactive prototype suite')}</div><h1>${e(name)}</h1>${desc?`<p>${e(desc)}</p>`:''}</div>${action}</div>`;
const heading=(name)=>`<h2 class="sectionhead">${e(name)}</h2>`;
const signInHelp=(text)=>`<details class="card auth-page-help"><summary>${icon('info')} <span>Page help</span></summary><p>${e(text)}</p></details>`;
const info=(text)=>`<aside class="card help"><h2>${icon('info')} Page help</h2><p>${e(text)}</p><details><summary>About this demo</summary><p>${currentWorkspace?'This private office stores records by workspace. The server checks membership for every data request.':'Demo changes stay in this browser and in the selected fictional constituency.'}</p></details></aside>`;
const frame=(body,help)=>`<div class="content ${body.includes('data-form=')&&!app?.mobile&&mode!=='public'?'with-aside':''}"><div class="stack">${body}</div>${info(help)}</div>`;
const empty=(text)=>`<div class="card"><p>${e(text)}</p></div>`;
const textField=(label,key,value='',opts={})=>`<label class="${opts.wide?'wide':''}">${e(label)}<input name="${key}" type="${opts.type||'text'}" value="${e(value)}" ${opts.required===false?'':'required'} ${opts.extra||''}></label>`;
const area=(label,key,value='',req=true)=>`<label class="wide">${e(label)}<textarea name="${key}" maxlength="1500" ${req?'required':''}>${e(value)}</textarea></label>`;
const select=(label,key,values,value='',req=true)=>`<label>${e(label)}<select name="${key}" ${req?'required':''}>${req?'<option value="">Choose…</option>':''}${values.map(x=>`<option value="${e(x)}" ${x===value?'selected':''}>${e(x)}</option>`).join('')}</select></label>`;
const file=(label,accept)=>`<label class="wide">${e(label)}<input name="attachment" type="file" accept="${accept}"><small>${label==='Electoral roll PDF'?'File and extracted personal fields stay in this tab.':label.startsWith('Source file')?'Choose a fictional workbook, CSV or PDF.':'Demo stores the attachment name as an evidence reference.'}</small></label>`;
const check=(label,key,on=false,value='on')=>`<label class="check"><input type="checkbox" name="${key}" value="${e(value)}" ${on?'checked':''}>${e(label)}</label>`;
const form=(kind,id,body,foot)=>`<form class="card stack" data-form="${kind}" data-id="${e(id)}"><div class="formgrid">${body}</div><div class="error" data-error hidden role="alert"></div><div class="row divider formfooter">${foot}</div></form>`;
const item=(name,desc)=>`<div><small>${e(name)}</small><div>${e(desc||'—')}</div></div>`;
const rowName=(r)=>`<div class="record" data-no-translation><strong>${e(r.title)}</strong><small>${e(r.id)}</small></div>`;
const table=(heads,rows)=>`<div class="tablewrap"><table class="table"><thead><tr>${heads.map(h=>`<th scope="col">${e(h)}</th>`).join('')}</tr></thead><tbody>${rows.map(r=>`<tr>${r.map(x=>`<td>${x}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
const navName=(m)=>m==='home'?'Home':m==='households'&&mode==='citizen'?'My household':m==='cases'&&mode==='citizen'?'My requests':m==='tasks'&&mode==='field'?'Tasks':modules[m][0];
const nav=(m,link)=>`<a class="navlink" href="${route(m)}" ${m===link?'aria-current="page"':''}>${icon(modules[m][1])}<span class="staffNavName">${e(navName(m))}</span></a>`;
const appCards=()=>Object.entries(apps).map(([key,a],i)=>`<a class="card appcard" href="/${key}/"><span class="tileicon bigger ${i%3===1?'orange':i%3===2?'green':''}">${icon(a.icon)}</span><div class="overline">${a.type}</div><h2>${a.name}</h2><p>${a.description}</p></a>`).join('');
function hub(){
 const steps=[
 ['Citizen request','Residents get an acknowledgement with a reference.','/citizen/#/cases/new','case'],
 ['Office triage','The service desk assigns an owner, priority and follow-up date.','/office/#/cases','office'],
 ['Field verification','Coordinators log the visit, evidence and next action.','/field/#/visits','pin'],
 ['Resolution and review','The office records the outcome and leaders review service performance.','/command/#/reports','chart']
 ];
 return `<div class="hub"><header class="mast">${brand(true)}<nav class="row mastnav" aria-label="Landing"><a href="#applications">Applications</a><a href="#workflow">How it works</a><a href="#data">Data & reports</a>${button('Public website','/public/','globe')}${languageControl()}${button('Sign in',loginHref(),'shield','primary')}${button('Private workspaces','https://infijanconnect360-demo.yatinkanekar.chatgpt.site/workspaces/','office')}</nav></header>
 <section class="hero hubHero"><div><div class="overline">Constituency services · Goa demonstration</div><h1>One constituency.<br><em>Every service connected.</em></h1><p>See how residents, field teams and the constituency office can work from one service record while leadership follows ward-level delivery, welfare reach and public works.</p><div class="row">${button('Explore applications','#applications','grid','amber')}${button('Open the Office Portal','/office/','office','secondary')}</div></div></section>
 <div class="hubStats">${[[number(totalPopulation),'Fictional residents'],[number(totalHouseholds),'Model households'],[wards.length,'Demo wards'],[pollingParts.length,'Polling parts']].map(([v,l])=>`<div><strong>${v}</strong><span>${l}</span></div>`).join('')}</div>
 <section class="hub-section" id="applications">${heading('Choose your workspace')}<p class="sectionLead">Each application has its own direct link. In one browser, the same demo record follows the work from intake to resolution.</p><div class="apps">${appCards()}</div></section>
 <section class="hub-section" id="workflow">${heading('Follow a request from start to finish')}<p class="sectionLead">Try a fictional drainage or streetlight request, then see how the office and field team handle it.</p><div class="journey">${steps.map(([label,detail,link,i])=>cardLink(label,detail,link,i)).join('')}</div></section>
 <section class="hub-section" id="data"><div class="demoBand stack"><div class="row between"><div>${heading('Constituency data and accountability')}<p>Explore ward profiles, household references and polling-part totals, then see how source batches and public notices are reviewed.</p></div><span class="pill">Fictional demonstration data</span></div><div class="tiles">${cardLink('Population explorer','Browse ward summaries and individual sample resident references.','/office/#/population','people')}${cardLink('Source review','Stage Census, roll and registrar batches for review.','/office/#/imports','database')}${cardLink('Service communications','Review consent-based audience estimates and simulated results.','/office/#/outreach','send')}${cardLink('Performance reports','Compare ward performance and export PDF or CSV.','/command/#/reports','chart')}</div></div></section>
 <section class="hub-section">${info('Open any application to begin. For a cross-role walkthrough, use the same browser and refer to the acknowledgement ID when opening the request in the Office Portal.')}</section><footer class="foot minor footer-disclosure"><span>InfiJanConnect360 · Goa</span><span>Prototype suite · Synthetic data · Simulated integrations</span></footer></div>`;
}
function shell(link,body){
 const primary=(mode==='citizen'?['home','cases','appointments','households','notifications']:['home','tasks','cases','visits','reports']).filter(m=>roleMenus().includes(m));
 const more=app.mobile?roleMenus().filter(m=>!primary.includes(m)):[];
 const mobileMenu=more.length?`<details class="mobile-menu"><summary class="btn">${icon('grid')} More</summary><nav aria-label="More sections">${more.map(m=>nav(m,link)).join('')}</nav></details>`:'';
 const bar=`<header class="topbar row between"><div class="row">${app.mobile?brand():`<strong>${e(app.name)}</strong>`}<span class="scopeBadge">${e(currentWs().name)}${currentWorkspace?'':' · Demo'}</span></div><div class="row headerTools">${app.mobile?'':`<span class="minor">${e(tr(roles[loginRole]?.title||'Demo access'))}</span>`}${notificationIcon()}${languageControl()}${mobileMenu}${currentWorkspace?button('Workspaces','https://infijanconnect360-demo.yatinkanekar.chatgpt.site/workspaces/','office'):app.mobile?act(tr('Switch role'),loginHref(mode),'people'):button('Switch role',loginHref(mode),'people')}<button class="iconbtn" type="button" data-sign-out aria-label="${e(tr('Sign out'))}" title="${e(tr('Sign out'))}">${icon('logout')}</button></div></header>`;
 const page=`<main class="page">${currentWorkspace&&privateError?`<p class="error" role="alert">${e(privateError)} Reload before editing again.</p>`:''}${toast?`<div class="msg" role="status" style="margin-bottom:15px">${e(toast)}</div>`:''}${body}</main>`;
 if(app.mobile)return `<div class="mobile">${bar}${page}<nav class="bottomnav" aria-label="Main">${primary.map(m=>nav(m,link)).join('')}</nav></div>`;
 if(mode==='public') return `<div class="publicLayout"><header class="mast">${brand()}<div class="row mastnav">${languageControl()}${button('Sign in',loginHref('citizen'),'shield','primary')}${button('All prototypes','/','grid')}</div></header><nav class="row publicnav" aria-label="Main">${roleMenus().map(m=>nav(m,link).replace('class="navlink"','class="btn"')).join('')}</nav>${page}</div>`;
 return `<div class="shell"><aside class="side">${brand()}<h2>${app.name}</h2><div class="tenant-label">${e(currentWs().assembly)}</div><nav aria-label="Main">${sectionMenu(link)}</nav></aside><div>${bar}${page}</div></div>`;
}
const stats=(values)=>`<div class="tiles">${values.map(([name,value,help,i])=>`<div class="card stat"><span class="tileicon">${icon(i)}</span><strong>${e(value)}</strong><p><b>${e(name)}</b></p><p>${e(help)}</p></div>`).join('')}</div>`;
const requestVisible=()=>data.cases.filter(r=>!r.archived).filter(r=>isCitizen?r.actor==='citizen':mode==='field'?fieldOwner(r.assignee):true);
const closed=(r)=>['Resolved','Closed'].includes(r.status);
const projected=(list)=>list.filter(r=>!closed(r));
const barChart=(values)=>`<div class="bars">${values.map(([label,val,max])=>`<div><div class="row between"><span>${e(label)}</span><b>${e(val)}</b></div><div class="meter" aria-hidden="true"><i style="width:${Math.min(100,val/(max||1)*100)}%"></i></div></div>`).join('')}</div>`;
const cardLink=(name,body,href,i)=>`<a class="card appcard" href="${href}"><span class="tileicon">${icon(i)}</span><h3>${e(name)}</h3><p>${e(body)}</p></a>`;
function overview(){
 if(loginRole==='party')return organisationPage();
 const latest=requestVisible().slice(0,3);
 const requests=`<section class="card"><div class="row between"><h2>${isCitizen?'My recent requests':'Recent requests'}</h2>${button('All requests',route('cases'),'case')}</div>${latest.length?latest.map(r=>`<div class="entry row between">${rowName(r)}${pill(r.status)}${act('View '+r.id,route('cases','view',r.id),'view')}</div>`).join(''):'<p>No requests to show.</p>'}</section>`;
 if(mode==='public')return publicHome();
 if(isCitizen) return frame(`<section class="hero compact"><div><div class="overline">Constituency services</div><h1>${mode==='public'?'Your constituency online':'How can we help today?'}</h1><p>Ask a question, report a local issue or find a public service.</p>${button('Raise a request',route('cases','new'),'plus','amber')}</div></section><div class="tiles">${cardLink('Track a request','See the current status and updates.',route('cases'),'case')}${cardLink('Appointments','Book office assistance or Janata Darbar.',mode==='citizen'?route('appointments'):'/citizen/'+route('appointments'),'calendar')}${cardLink('Welfare & notices','Find available schemes and community updates.',route('services'),'heart')}${cardLink('Community programmes','See upcoming activities.',route('programmes'),'people')}${cardLink('Notifications','Read service notices from your constituency and ward offices.',route('notifications'),'bell')}${cardLink('My household','Review your confirmed household links.',route('households'),'people')}${cardLink('Blood donation assistance','Register or request coordination.',route('blood'),'blood')}${cardLink('Job portal','Find and apply for local opportunities.',route('jobs'),'briefcase')}${cardLink('Work and business profile','Update occupation and skills.',route('work-profile'),'staff')}</div>${mode==='citizen'?requests:''}`,modules.home[2]);
 if(mode==='admin') return frame(title('Platform administration','Manage and review the demonstration workspaces.')+stats([['Workspaces',data.tenants.length,'Teams in this demo','office'],['Role grants',data.access.length,'Illustrative permissions','shield'],['Source batches',data.batches.length,'Import activity','database'],['Audit entries',data.audit.length,'Tracked activity','clock']])+`<div class="tiles">${cardLink('Workspace profiles','Elected, former and aspiring teams.',route('tenants'),'office')}${cardLink('Roles & access','Open the sample role matrix.',route('access'),'shield')}${cardLink('Audit history','Review recent changes.',route('audit'),'clock')}</div>`,modules.home[2]);
 if(mode==='field') return frame(`<section class="hero compact"><div><div class="overline">Field coordinator</div><h1>Today in the field</h1><p>Open your assigned cases and submit verification notes.</p>${button('Log a visit',route('visits','new'),'plus','amber')}</div></section>`+stats([['Assigned requests',projected(requestVisible()).length,'Cases to follow up','case'],['Field visits',data.visits.length,'Saved visit records','pin']])+requests,modules.home[2]);
 return officeHome(latest,requests);
}
const caseStates=['Acknowledged','Assigned','In progress','Referred','Awaiting citizen','Resolved','Closed','Reopened'];
const allowedCase={
 Acknowledged:['Assigned','In progress','Referred','Awaiting citizen','Resolved'],
 Assigned:['In progress','Referred','Awaiting citizen','Resolved'],
 'In progress':['Assigned','Referred','Awaiting citizen','Resolved'],
 Referred:['Assigned','In progress','Awaiting citizen','Resolved'],
 'Awaiting citizen':['Assigned','In progress','Referred','Resolved'],
 Resolved:['Closed','Reopened'],Closed:['Reopened'],Reopened:['Assigned','In progress','Referred','Awaiting citizen','Resolved']
};
const filterBar=(...args)=>listingToolbar(...args);
const sift=(...args)=>siftAdvanced(...args);
function timeline(log=[]){
 return log.length?`<div class="stack">${[...log].reverse().map(x=>`<div class="entry"><div class="row between"><strong>${e(x.visibility||'Update')}</strong><small>${format(x.date)}</small></div><p>${e(x.text)}</p>${x.attachment?`<small>Attachment · ${e(x.attachment)}</small>`:''}</div>`).join('')}</div>`:'<p>No updates yet.</p>';
}
function cases(action,id){
 const r=requestVisible().find(x=>x.id===id);
 if(action==='delete'&&r&&permissionsForDelete('cases'))return removePage('cases',r);
 if(action==='bulk'&&mode==='office'){
  const queue=data.cases.filter(r=>selectedCases.has(r.id)&&!closed(r));
  if(!queue.length)return frame(title('Select requests to assign')+button('Back to request register',route('cases'),'case'),modules.cases[2]);
  return frame(title('Assign selected requests',queue.length+' open requests selected')+
   `<section class="card">${table(['Reference','Request','Current assignee','Status'],queue.map(r=>[e(r.id),e(r.title),e(ownerLabel(r.assignee)),pill(r.status)]))}</section>`+
   form('case-bulk','',ownerSelect('Case owner','assignee',currentWorkspace?'':'Field Coordinator')+
    textField('New follow-up date (optional)','due','',{type:'date',required:false})+area('Assignment note','note')+
    check('Add the assignment note to the public timeline','public'),submit('Apply assignments')+cancel('cases')),
   'Only open requests can be assigned in bulk. Cases keep their current status unless that status allows an assignment transition.');
 }
 if(action==='new'&&mode!=='field'&&mode!=='command'){
  return frame(title('Raise a request','The demo automatically issues a reference and acknowledgement.')+form('case-new','',
   textField('Title','title','',{wide:true,extra:'maxlength="100"'})+select('Category','category',masterOptions('caseCategories'))+select('Locality','locality',localities)+
   select('Intake channel','intake',isCitizen?['Citizen app','Web portal']:masterOptions('intake'),isCitizen?(mode==='public'?'Web portal':'Citizen app'):'Walk-in')+
   textField('Nearby landmark','landmark','',{required:false})+textField('Previous request reference','parent','',{required:false})+
   select('Preferred update channel','reply',['In-app','Email','SMS','WhatsApp'],'In-app')+
   area('Describe the issue or question','description')+file('Supporting attachment (optional)','.pdf,image/*')+
   (isCitizen?'':select('Priority','priority',['Normal','High','Urgent'],'Normal')+ownerSelect('Case owner','assignee','',false)+textField('Linked citizen reference','residentId','',{required:false,extra:'placeholder="RES-000001"'})),
   submit('Submit request')+cancel('cases')),'Choose the location and category that best match the issue. The title and description appear on the case record. Use sample information.');
 }
 if(action&& !r) return frame(title('Request unavailable')+button('Back to requests',route('cases'),'case'),modules.cases[2]);
 if(action==='edit'&&mode==='office'){
  const next=[r.status,...(allowedCase[r.status]||[])];
  return frame(title('Update '+r.id,r.title)+form('case-edit',id,
   select('Status','status',next,r.status)+select('Priority','priority',['Normal','High','Urgent'],r.priority)+ownerSelect('Case owner','assignee',r.assignee,false)+
   textField('Follow-up due','due',r.due,{type:'date',required:false})+select('Department','department',['Not assigned',...masterOptions('departments',r.department)],r.department||'Not assigned',false)+textField('Department reference','departmentRef',r.departmentRef,{required:false})+
   textField('Linked citizen reference','residentId',r.residentId,{required:false})+select('Update visibility','visibility',['Public','Internal'],'Public')+area('Update note','note')+area('Resolution outcome','resolution',r.resolution,false)+file('Supporting attachment (optional)','.pdf,image/*'),
   submit('Save update')+button('Cancel',route('cases','view',id),'view')),'Record what changed and the next step. Enter a department for referrals and a clear outcome when marking resolved. Public notes appear in the Citizen App.');
 }
 if(action==='update'&&mode==='field'){
  return frame(title('Submit field verification',r.title)+form('case-field',id,select('Verification outcome','outcome',['Issue verified','Further visit needed','Work verified'])+area('Field observations','note')+file('Evidence (optional)','.pdf,image/*'),submit('Submit field update')+button('Cancel',route('cases','view',id),'view')),'Record what you observed at the site. The office reviews this internal update and publishes a citizen-facing response as needed.');
 }
 if(action==='feedback'&&isCitizen&&closed(r)){
  return frame(title('Share resolution feedback',r.title)+form('case-feedback',id,select('Feedback','rating',['Resolved to my satisfaction','Partially resolved','Issue persists'])+area('Additional details','note',r.feedback?.note,false),submit('Save feedback')+button('Cancel',route('cases','view',id),'view')),'Tell the office whether the resolution addressed your issue.');
 }
 if(r){
  const actionBtn=mode==='office'?button('Update request',route('cases','edit',id),'edit','primary'):mode==='field'?button('Field verification',route('cases','update',id),'pin','primary'):isCitizen&&closed(r)?button('Share feedback',route('cases','feedback',id),'edit','primary'):'';
  const document=docAction('case-document',closed(r)?'Resolution PDF':'Acknowledgement PDF',reportDoc(r.id+' · '+r.title,[['Request reference',r.id],['Category',r.category],['Ward',r.locality],['Status',r.status],['Follow-up date',format(r.due)],['Details',r.description],...(r.resolution?[['Resolution',r.resolution]]:[])]));
  const summary=`<section class="card stack"><div class="row between">${pill(r.status)}<span class="minor">${e(r.category)}</span></div><p>${e(r.description)}</p><div class="formgrid">${item('Locality',r.locality)}${r.landmark?item('Landmark',r.landmark):''}${r.parent?item('Previous reference',r.parent):''}${r.intake?item('Intake channel',r.intake):''}${r.reply?item('Preferred update channel',r.reply):''}${item('Department',r.department)}${item('Follow-up due',format(r.due))}${isCitizen?'':item('Assigned to',ownerLabel(r.assignee))+item('Priority',r.priority)+item('Department reference',r.departmentRef)}${r.attachment?item('Supporting attachment',r.attachment):''}</div>${r.resolution?`<div class="divider"><h3>Resolution</h3><p>${e(r.resolution)}</p></div>`:''}${r.feedback?`<p><b>Feedback</b> · ${e(r.feedback.rating)} ${e(r.feedback.note)}</p>`:''}</section>`;
  return frame(title(r.id,r.title,`<div class="row">${actionBtn}${document}</div>`)+summary+`<section class="card"><h2>Request history</h2>${timeline(r.log.filter(x=>!isCitizen||x.visibility==='Public'))}</section>`+button('Back to requests',route('cases'),'case'),modules.cases[2]);
 }
 const list=sift('cases',requestVisible());
 const pg=controls('cases',list,{capture:'Request register',columns:['Reference','Request','Ward','Category','Status','Follow-up date'],serialize:r=>[r.id,r.title,r.locality,r.category,r.status,r.due]});
 const lookup=mode==='public'?`<section class="card"><h2>Track by reference</h2><form class="row" data-form="case-lookup"><input class="grow" style="width:auto" name="ref" aria-label="Request reference" placeholder="JC-1042" required>${submit('Track','view')}<p class="error" data-error hidden></p></form></section>`:'';
 const staffSelect=mode==='office';
 const pick=(r)=>`<input type="checkbox" data-pick-case="${e(r.id)}" aria-label="Select ${e(r.id)}" ${selectedCases.has(r.id)?'checked':''} ${closed(r)?'disabled':''}>`;
 const bulk=staffSelect?`<div class="row between bulk-actions"><span class="minor">${selectedCases.size?number(selectedCases.size)+' selected':'Select open requests for bulk assignment'}</span><div class="row">${selectedCases.size?button('Assign selected',route('cases','bulk'),'people','primary')+'<button class="btn" type="button" data-clear-selection>Clear selection</button>':''}</div></div>`:'';
 const rows=app.mobile?`<div class="stack">${pg.slice.map(r=>`<div class="card listcard"><div class="row between"><small>${e(r.id)}</small>${pill(r.status)}</div><h3>${e(r.title)}</h3><p>${e(r.locality)}</p><div class="row">${button('View request',route('cases','view',r.id),'view')}</div></div>`).join('')}</div>`:
 table([...(staffSelect?['Select']:[]),'Request','Locality','Status','Due','Actions'],pg.slice.map(r=>[...(staffSelect?[pick(r)]:[]),rowName(r),e(r.locality),pill(r.status),format(r.due),`<div class="actions">${act('View '+r.id,route('cases','view',r.id),'view')}${mode==='office'?act('Edit '+r.id,route('cases','edit',r.id),'edit'):''}${permissionsForDelete('cases')?act('Delete '+r.id,route('cases','delete',r.id),'trash'):''}</div>`]));
 return frame(title(navName('cases'),isCitizen?'Track updates from the constituency office.':'Review cases, assignments and department follow-ups.',mode==='office'||isCitizen?button('Raise a request',route('cases','new'),'plus','primary'):'')+lookup+
 (mode==='public'?'':`<section class="card">${filterBar('cases',caseStates)}${bulk}${list.length?rows:'<p>No matching requests.</p>'}${pg.foot}</section>`),modules.cases[2]);
}
const canWrite=(m)=>mode==='office'||mode==='admin'||(mode==='field'&&['visits','tasks'].includes(m))||(mode==='citizen'&&m==='appointments');
const canEdit=(m,r)=>canWrite(m)&&(mode!=='field'||m!=='tasks'||fieldOwner(r.owner))&&(mode!=='citizen'||r.actor==='citizen'&&r.status==='Requested');
const records=(m)=>(m==='projects'&&isCitizen?data[m].map(publicProjectView):data[m]).filter(r=>!r.archived).filter(r=>mode==='field'&&m==='tasks'?fieldOwner(r.owner):mode==='citizen'&&m==='appointments'?r.actor==='citizen':isCitizen&&m==='schemes'?r.status==='Published':isCitizen&&m==='programmes'?r.status!=='Draft':true);
function projectMap(list){
 const svg='<svg viewBox="0 0 500 250" preserveAspectRatio="none" role="img" aria-label="Illustrative location map"><path d="M0 150Q135 85 245 138T505 43" stroke="#b8dbef" stroke-width="29" fill="none"/><path d="M45 0Q96 119 252 145T468 250M0 212Q181 175 260 47T490 29M164 0Q207 95 144 250" stroke="#e2d0ac" stroke-width="9" fill="none"/><path d="M45 0Q96 119 252 145T468 250M0 212Q181 175 260 47T490 29M164 0Q207 95 144 250" stroke="#fffef5" stroke-width="5" fill="none"/></svg>';
 return `<section class="card"><div class="row between"><h2>Work locations</h2><small>Illustrative map</small></div><div class="map">${svg}${list.slice(0,3).map(r=>act('View '+r.title,route('projects','view',r.id),'pin')).join('')}</div></section>`;
}
function registry(m,action,id){
 const r=records(m).find(x=>x.id===id);
 const label=labels[m];
 if(m==='programmes'&&r&&action==='recap'&&mode==='office'&&r.status==='Completed'&&canEdit(m,r))return recapPage(r);
 if(m==='projects'&&r&&action==='progress'&&canUpdateWork())return workUpdateForm(r);
 if(m==='projects'&&r&&action?.startsWith('review-'))return reviewWorkForm(r,action.slice(7));
 if(action==='delete'&&r&&permissionsForDelete(m))return removePage(m,r);
 if(action==='new'&&canWrite(m)||action==='edit'&&r&&canEdit(m,r)){
  const adding=!r;
  const extra=m==='projects'&&adding?textField('Completion (%)','progress',r?.progress??0,{type:'number',extra:'min="0" max="100"'})+textField('Current milestone','milestone',r?.milestone,{required:false}):
   m==='visits'?select('Related request','related',['No request',...data.cases.filter(x=>fieldOwner(x.assignee)).map(x=>x.id)],r?.related||'No request'):'';
  const status=mode==='citizen'||m==='projects'&&!adding?'':select('Status','status',statuses[m],r?.status||statuses[m][0]);
  const owner=['tasks','visits','documents'].includes(m)?ownerSelect(m==='tasks'?'Task owner':owners[m],'owner',r?.owner):m==='projects'?select('Owning department','owner',masterOptions('departments',r?.owner),r?.owner||masterOptions('departments')[0]):m==='appointments'&&mode==='citizen'?select('Meeting type','owner',['Office consultation','Janata Darbar','Department follow-up'],r?.owner):textField(owners[m],'owner',r?.owner);
  return frame(title((adding?'Add ':'Edit ')+label,r?.title||'')+form('record',id||'',
   textField('Title','title',r?.title,{wide:true,extra:'maxlength="100"'})+owner+select('Locality','locality',localities,r?.locality||localities[0])+status+
   textField(m==='appointments'?'Preferred date':'Date / target','date',r?.date||today(),{type:'date'})+(m==='appointments'?textField('Preferred time','time',r?.time||'10:00',{type:'time'}):'')+
   extra+advancedRecord(m,r)+(m==='appointments'&&mode==='office'?ownerSelect('Appointment coordinator','assignedTo',r?.assignedTo,false):'')+(m==='tasks'?select('Task type','taskType',masterOptions('taskTypes',r?.taskType),r?.taskType||masterOptions('taskTypes')[0])+textField('Linked case or project reference','linkedRecord',r?.linkedRecord,{required:false}):'')+(m==='programmes'?select('Programme category','programmeCategory',masterOptions('programmeCategories',r?.programmeCategory),r?.programmeCategory||masterOptions('programmeCategories')[0]):'')+(['schemes','programmes'].includes(m)?mediaField(r):'')+(m==='tasks'?taskEditor(r):area(m==='visits'?'Observations and outcome':'Details','description',r?.description))+file('Supporting attachment (optional)','.pdf,image/*,.docx,.xlsx'),
   submit(adding?'Save '+label:'Save changes')+cancel(m)).replace('data-form="record"','data-form="record" data-module="'+m+'"'),modules[m][2]);
 }
 if(action&&r){
  const actionBtn=canEdit(m,r)?button('Edit '+label,route(m,'edit',id),'edit','primary'):'';
  const pdfLabel=m==='appointments'?'Appointment slip PDF':m==='visits'?'Visit report PDF':m==='projects'?'Work brief PDF':m==='programmes'?'Programme brief PDF':m==='documents'?'Correspondence PDF':'Record PDF';
  const safeDetail=[['Reference',r.id],['Status',r.status],['Ward',r.locality],['Date',format(r.date)],['Details',r.description]];
  if(m==='appointments')safeDetail.push(['Meeting',r.owner],['Time',r.time],['Venue',r.venue||'Constituency service desk']);
  if(m==='projects')safeDetail.push(['Department',r.owner],['Progress',r.progress+'%']);
  const printed=docAction('record-pdf',pdfLabel,reportDoc(r.title,safeDetail));
  const actionLinks=m==='programmes'&&isCitizen&&['Open','Scheduled'].includes(r.status)?button('Register interest',route('programmes','register',id),'plus','primary'):'';
  if(m==='programmes'&&action==='register'&&isCitizen) return frame(title('Register interest',r.title)+form('programme-register',id,textField('Demo participant name','name')+select('Locality','locality',localities,localities[0]),submit('Register')+cancel(m)),modules[m][2]);
  return frame(title(r.title,r.id,`<div class="row">${actionBtn||actionLinks}${printed}</div>`)+`<section class="card stack"><div>${pill(r.status)}</div>${m==='tasks'?`<div class="taskbody" data-no-translation>${taskMarkup(r.description)}</div>`:`<p data-no-translation>${e(r.description)}</p>`}<div class="formgrid">${item(owners[m],['tasks','visits','documents'].includes(m)?ownerLabel(r.owner):r.owner)+(m==='appointments'&&mode==='office'?item('Appointment coordinator',ownerLabel(r.assignedTo)):'')}${m==='tasks'?item('Task type',r.taskType)+item('Linked reference',r.linkedRecord):''}${m==='programmes'?item('Programme category',r.programmeCategory):''}${item('Locality',r.locality)}${item('Date / target',format(r.date)+(r.time?' · '+r.time:''))}${r.attachment?item('Attachment',r.attachment):''}${r.related&&r.related!=='No request'?item('Related request',r.related):''}${recordDetails(m,r)}</div>${m==='projects'?`<div class="divider">${barChart([['Progress',Number(r.progress),100]])}<p>Milestone · ${e(r.milestone||r.status)}</p></div>`:''}${m==='programmes'?item('Demo registrations',String(r.registrations||0)):''}</section>`+(['schemes','programmes'].includes(m)?embedVideo(r.videoId,r.title):'')+(m==='programmes'?recapSection(r):'')+(m==='projects'?workTimeline(r):'')+button('Back to '+navName(m).toLowerCase(),route(m),modules[m][1]),modules[m][2]);
 }
 const list=sift(m,records(m));
 const pg=controls(m,list,{capture:navName(m),columns:['Reference','Title',owners[m],'Ward','Status','Date'],serialize:r=>[r.id,r.title,r.owner,r.locality,r.status,r.date]});
 const entries=app.mobile||isCitizen?`<div class="tiles">${pg.slice.map(r=>`<div class="card listcard">${pill(r.status)}<h3>${e(r.title)}</h3><p>${e(r.owner)} · ${format(r.date)}</p><div class="row">${button('View',route(m,'view',r.id),'view')}${canEdit(m,r)?act('Edit '+r.title,route(m,'edit',r.id),'edit'):''}${permissionsForDelete(m)?act('Delete '+r.id,route(m,'delete',r.id),'trash'):''}</div></div>`).join('')}</div>`:
 table(['Title',owners[m],'Locality','Status','Actions'],pg.slice.map(r=>[rowName(r),e(['tasks','visits','documents'].includes(m)?ownerLabel(r.owner):r.owner),e(r.locality),pill(r.status),`<div class="actions">${act('View '+r.title,route(m,'view',r.id),'view')}${canEdit(m,r)?act('Edit '+r.title,route(m,'edit',r.id),'edit'):''}${permissionsForDelete(m)?act('Delete '+r.id,route(m,'delete',r.id),'trash'):''}</div>`]));
 const add=canWrite(m)&&!(mode==='field'&&m==='tasks')?button(m==='appointments'&&mode==='citizen'?'Book an appointment':'Add '+label,route(m,'new'),'plus','primary'):'';
 return frame(title(navName(m),'',add)+(m==='projects'?button('Latest development progress',route('work-updates'),'clock')+projectMap(list):m==='directory'?`<section class="card"><h2>What belongs in this directory</h2><p>Use it for public assets, institutions and local service points. Ward boundaries and polling references are in Geography &amp; booths. Personal and family records have their own registers.</p></section>`:'')+`<section class="card">${filterBar(m,statuses[m])}${list.length?entries:'<p>No matching records.</p>'}${pg.foot}</section>`,modules[m][2]);
}
const demoRows=(feed)=>({
 Census:[{ref:'GEO-DEMO-001',value:'Population 4,260; households 1,082'},{ref:'GEO-DEMO-002',value:'Population 3,710; households 945'}],
 'Electoral roll':[{ref:'PART-DEMO-018',value:'Polling part 18; 812 electors; sample revision'},{ref:'PART-DEMO-019',value:'Polling part 19; 741 electors; sample revision'}],
 Birth:[{ref:'REG-B-DEMO-018',value:'New registrar event for local service register review'}],
 Death:[{ref:'R-002',value:'Verified demo registrar match proposed for status update'},{ref:'R-UNKNOWN',value:'Registrar event requires manual matching'}]
})[feed].map(x=>({...x}));
function classify(b,rows){
 const applicable=data.batches.filter(x=>x.status==='Approved'&&x.feed===b.feed&&x.locality===b.locality).flatMap(x=>x.changes||[]);
 const refs=new Set();
 return rows.map(r=>{
  let kind='New';
  if(!r.ref||!r.value)kind='Exception';
  else if(refs.has(r.ref))kind='Duplicate';
  else if(b.feed==='Death'&&!data.contacts.some(x=>x.id===r.ref))kind='Exception';
  else {
   const prior=applicable.find(x=>x.ref===r.ref&&['New','Update'].includes(x.kind));
   if(prior)kind=prior.value===r.value?'Duplicate':'Update';
  }
  if(r.ref)refs.add(r.ref);
  return {...r,kind};
 });
}
function imports(action,id){
 if(['scan','scan-review'].includes(action))return rollImport(action);
 const r=data.batches.find(x=>x.id===id);
 const opts=Object.keys(sources);
 const addActions=`<div class="row">${button('Scan electoral roll PDF',route('imports','scan'),'view','primary')}${button('Upload batch',route('imports','new'),'upload')}${button('Run demo sync',route('imports','sync'),'sync')}${button('Connector settings',route('imports','connect'),'edit')}</div>`;
 if(['new','sync','connect'].includes(action)){
  const sync=action==='sync', connect=action==='connect';
  return frame(title(connect?'Configure source connector':sync?'Run a demo API sync':'Upload a source batch')+
   form('import-'+action,'',select('Source','feed',opts,'Census')+
   select('Geography','locality',['All demo wards',...localities],'All demo wards')+
   (connect?select('Update mode','method',['Scheduled version check','Incremental polling','Webhook'],'Scheduled version check')+textField('Connector label','title','Demo source adapter')+textField('Cadence or event','version','Daily at 06:00 IST',{wide:true}):
   textField('Release, roll revision or event window','version',sync?'DEMO-2026-12':'',{wide:true})+
   textField('Source issue date','sourceDate',today(),{type:'date'})+textField('Authority or ticket reference','sourceRef','',{required:false})+
   select('Batch intent','intent',['Baseline release','Incremental update','Correction'],'Incremental update')+
   (sync?select('Run type','method',['Scheduled pull','New registration webhook','Corrections replay'],'Scheduled pull'):
   file('Source file (sample only)','.xlsx,.csv,.pdf')+`<div class="wide row">${button('Excel sample','/assets/source-template.xlsx','download')}${button('CSV sample','/assets/source-template.csv','download')}${button('PDF sample','/assets/source-template.pdf','download')}</div>`+
   check('Use built-in sample rows','sample'))),
   submit(connect?'Save demo connector':sync?'Fetch sample records':'Validate and stage',sync?'sync':'check')+cancel('imports')),
   connect?'Model the geography, cadence and ingestion mode. The settings describe a simulated adapter and do not store endpoint credentials.':sync?'Select a source and run type. The simulated pull or webhook enters the same review queue as a file upload.':'Excel and CSV use Reference and Value columns. For PDF, stage the document then enter extracted rows on the review page. Use fictional files only.');
 }
 if(action==='map'&&r&&r.status==='Needs mapping'){
  return frame(title('Map PDF rows',r.title)+form('import-map',id,area('Paste Reference and Value, one pair per line separated by a comma','mapping'),submit('Validate mapped rows')+cancel('imports')),'The demo records the PDF filename and uses rows you enter here. Check each reference and value against the document before staging.');
 }
 if(action==='review'&&r&&r.status==='Review'){
  const valid=r.changes.filter(x=>['New','Update'].includes(x.kind)).length;
  return frame(title('Review source batch',r.title)+form('import-review',id,
   select('Decision','decision',valid?['Approve valid rows','Reject batch']:['Reject batch'])+area('Review note','note')+check('I reviewed the proposed changes and unresolved exceptions.','confirmed'),
   submit('Save decision')+button('Cancel',route('imports','view',id),'view')),'Approval applies valid rows only. Duplicate and exception rows stay visible in the batch history.');
 }
 if(r){
  const docs=docAction('import-pdf','Reconciliation PDF',{title:r.title,subtitle:r.id+' / '+r.status+' / '+r.locality,columns:['Reference','Proposed value','Review result'],rows:(r.changes||[]).map(x=>[x.ref,x.value,x.kind]),description:r.note||'Source intake and reconciliation record.'});
  const proceed=r.status==='Needs mapping'?button('Map PDF rows',route('imports','map',id),'edit','primary'):r.status==='Review'?button('Review batch',route('imports','review',id),'check','primary'):'';
  return frame(title(r.title,r.id,`<div class="row">${proceed}${docs}</div>`)+
   `<section class="card stack"><div class="row between">${pill(r.status)}<small>${format(r.date)}</small></div><div class="formgrid">${item('Source',r.feed)}${item('Release or revision',r.version)}${item('Geography',r.locality)}${item('Ingestion method',r.method)}${r.sourceDate?item('Source issue date',format(r.sourceDate)):''}${r.sourceRef?item('Authority reference',r.sourceRef):''}${r.intent?item('Batch intent',r.intent):''}${r.filename?item('Source file',r.filename):''}${r.note?item('Review note',r.note):''}</div></section><section class="card"><h2>Proposed changes</h2>${r.changes?.length?table(['Reference','Value','Result'],r.changes.map(x=>[e(x.ref)||'—',e(x.value)||'—',pill(x.kind)])):'<p>Map the PDF records to see proposed changes.</p>'}</section>`+
   button('Back to data feeds',route('imports'),'database'),modules.imports[2]);
 }
 const batches=sift('imports',data.batches);
 const pg=controls('imports',batches,{capture:'Source batch register',columns:['Reference','Source','Release','Geography','Status','Date'],serialize:b=>[b.id,b.feed,b.version,b.locality,b.status,b.date]});
 return frame(title('Official data feeds','Source registers, staging, review and audit.',addActions)+
 `<div class="split">${opts.map(f=>`<section class="card listcard"><div class="row between"><h3>${e(f)}</h3>${pill(data.connections[f]?'Simulated adapter':'File / simulated API')}</div><p>${e(sources[f].details)}</p><small>${e(data.connections[f]?.method||sources[f].mode)} · ${e(sources[f].value)}</small><a href="${sources[f].url}" target="_blank" rel="noopener">${e(sources[f].authority)}</a></section>`).join('')}</div><section class="card"><h2>Batch history</h2>${filterBar('imports',['Approved','Review','Needs mapping','Rejected'])}${table(['Batch','Geography','Status','Actions'],pg.slice.map(b=>[rowName(b),e(b.locality),pill(b.status),`<div class="actions">${act('View '+b.id,route('imports','view',b.id),'view')}${b.status==='Review'?act('Review '+b.id,route('imports','review',b.id),'check'):b.status==='Needs mapping'?act('Map '+b.id,route('imports','map',b.id),'edit'):''}</div>`]))}${pg.foot}</section>`,modules.imports[2]);
}
function audience(r){
 const contacts=data.contacts.filter(x=>r.audience==='All demo wards'||r.audience===x.ward);
 return Object.fromEntries(r.channels.map(c=>{
  const eligible=contacts.filter(x=>x.opt.includes(c)&&!x.inactive).length;
  return [c,{eligible,optouts:contacts.length-eligible}];
 }));
}
function outreach(action,id){
 const r=data.campaigns.find(x=>x.id===id&&!x.archived);
 if(action==='delete'&&r&&permissionsForDelete('outreach'))return removePage('outreach',r);
 if(action==='new'||action==='edit'&&r?.status==='Draft'){
  return frame(title(r?'Edit public-service notice':'Compose public-service notice')+form('campaign',id||'',
   textField('Notice title','title',r?.title,{wide:true})+select('Audience','audience',['All demo wards',...localities],r?.audience||'All demo wards')+
   select('Message language','language',['English','Konkani (Devanagari)','Marathi','Hindi'],r?.language||'English')+
   `<fieldset class="wide"><legend>Delivery channels</legend><div class="row">${channels.map(c=>check(c,'channel',r?.channels.includes(c),c)).join('')}</div></fieldset>`+
   select('WhatsApp template','template',['Service announcement','Appointment reminder','Programme reminder'],r?.template||'Service announcement')+
   textField('Scheduled date','date',r?.date||today(),{type:'date'})+textField('Scheduled time (IST)','time',r?.time||'10:00',{type:'time'})+
   select('Notice type','purpose',['Service announcement','Public works disruption','Programme reminder','Appointment update'],r?.purpose||'Service announcement')+
   textField('Related programme or work reference','reference',r?.reference,{required:false})+
   textField('Service link','serviceLink',r?.serviceLink,{type:'url',required:false})+
   area('Message','message',r?.message),submit('Save draft')+cancel('outreach')),'Use a service notice, select its language and choose one or more channels. Audience counts use the synthetic service subscriber list and channel consent.');
 }
 if(r&&((action==='review'&&r.status==='Draft')||(action==='dispatch'&&r.status==='Approved')||(action==='retry'&&r.status==='Simulated delivery'&&Object.values(r.counts||{}).some(x=>x.failed)))){
  const label=action==='review'?'Approve notice':action==='retry'?'Retry failed demo deliveries':'Simulate scheduled dispatch';
  const counts=action==='retry'?r.counts:audience(r);
  return frame(title(label,r.title)+`<section class="card stack"><p>${e(r.message)}</p>${table(['Channel','Eligible','Suppressed','Failed'],Object.entries(counts).map(([c,n])=>[e(c),n.eligible,n.optouts,n.failed??'—']))}</section>`+
   form('campaign-'+action,id,check('I reviewed the notice, channels and audience.','confirmed'),submit(label,action==='review'?'check':'send')+button('Cancel',route('outreach','view',id),'view')),
   'Recipient counts are recalculated before simulated dispatch. This workflow records a demo result and makes no provider requests.');
 }
 if(r){
  const counts=r.counts||audience(r);
  const actions=r.status==='Draft'?button('Edit draft',route('outreach','edit',id),'edit')+button('Review & approve',route('outreach','review',id),'check','primary'):r.status==='Approved'?button('Simulate dispatch',route('outreach','dispatch',id),'send','primary'):r.status==='Simulated delivery'&&Object.values(r.counts||{}).some(x=>x.failed)?button('Retry failed',route('outreach','retry',id),'sync'):'';
  const pdf=docAction('notice-pdf','Delivery summary PDF',{title:r.title,subtitle:r.id+' / '+r.status+' / '+r.audience,columns:['Channel','Eligible','Suppressed','Delivered','Failed'],rows:Object.entries(counts).map(([c,n])=>[c,n.eligible,n.optouts,n.sent??'--',n.failed??'--']),description:'Simulated communication. '+r.message});
  return frame(title(r.title,r.id,`<div class="row">${actions}${pdf}</div>`)+`<section class="card stack"><div class="row between">${pill(r.status)}<small>${format(r.date)} · ${e(r.time||'10:00')} IST</small></div><div class="formgrid">${item('Audience',r.audience)}${item('Message language',r.language)}${r.purpose?item('Notice type',r.purpose):''}${r.reference?item('Related reference',r.reference):''}${r.channels.includes('WhatsApp')?item('WhatsApp template',r.template||'Service announcement'):''}</div><div class="divider"><h3>Message preview</h3><p>${e(r.message)}</p></div></section><section class="card"><h2>Channel results</h2>${table(['Channel','Eligible','Suppressed','Delivered','Failed'],Object.entries(counts).map(([c,n])=>[e(c),n.eligible,n.optouts,n.sent??'—',n.failed??'—']))}</section>`+button('Back to communications',route('outreach'),'send'),modules.outreach[2]);
 }
 const campaigns=sift('outreach',data.campaigns.filter(x=>!x.archived));
 const pg=controls('outreach',campaigns,{capture:'Public-service notice register',columns:['Reference','Notice','Channels','Audience','Status','Date'],serialize:r=>[r.id,r.title,r.channels.join(', '),r.audience,r.status,r.date]});
 return frame(title('Public-service communications','Draft, approve and simulate Email, SMS and WhatsApp notices.',button('Compose notice',route('outreach','new'),'plus','primary'))+
 `<section class="card">${filterBar('outreach',['Draft','Approved','Simulated delivery'])}${table(['Notice','Channels','Audience','Status','Actions'],pg.slice.map(r=>[rowName(r),e(r.channels.join(', ')),e(r.audience),pill(r.status),`<div class="actions">${act('View '+r.title,route('outreach','view',r.id),'view')}${r.status==='Draft'?act('Edit '+r.title,route('outreach','edit',r.id),'edit'):''}${permissionsForDelete('outreach')?act('Delete '+r.id,route('outreach','delete',r.id),'trash'):''}</div>`]))}${pg.foot}</section>`,modules.outreach[2]);
}
const noticeList=()=>data.campaigns.filter(x=>x.status==='Simulated delivery').sort((a,b)=>b.date.localeCompare(a.date)).slice(0,5);
function misc(m){
 if(m==='services'){
  const notices=[...noticeFeed(data,{publicOnly:mode==='public'}),...noticeList()].slice(0,9);
  return frame(title('Services & notices','Welfare information, public notices and message preferences.')+
   `<section class="card"><h2>Welfare schemes</h2>${data.schemes.filter(r=>r.status==='Published').map(r=>`<div class="entry"><h3>${e(r.title)}</h3><p>${e(r.description)}</p>${embedVideo(r.videoId,r.title)}</div>`).join('')}</section><section class="card"><h2>Public-service notices</h2>${notices.map(r=>`<div class="entry"><h3>${e(r.title)}</h3><p>${e(r.message)}</p>${embedVideo(r.videoId,r.title)}</div>`).join('')||'<p>No notices published in this demo.</p>'}</section>`+
   (mode==='citizen'?form('preferences','',`<h2 class="wide">Demo contact preferences</h2>`+channels.map(c=>check(c,c,data.preferences[c])).join(''),submit('Save preferences')):''),modules.services[2]);
 }
 if(m==='audit'){
  const events=sift('audit',data.audit);
  const pg=controls('audit',events,{capture:'Audit activity register',columns:['Event','Reference or details','Actor','Date'],serialize:r=>[r.title,r.detail,r.actor||'Current demo role',r.date]});
  return frame(title('Audit history','Review actions by date, ward and search term.')+
   `<section class="card">${filterBar('audit',[])}${table(['Event','Reference / details','Actor','Date'],pg.slice.map(r=>[e(r.title),e(r.detail),e(r.actor||'Current demo role'),format(r.date)]))}${pg.foot}</section>`,modules.audit[2]);
 }
 if(m==='roadmap')return frame(title('Development plan','Five-year implementation plan and long-term horizon.')+
  `<section class="card"><h2>Five-year plan</h2>${table(['Year','Focus','Outcome'],[['1','Establish the foundation','Launch workspaces and service request workflows'],['2','Expand citizen services','Add more localities, field coverage and welfare referrals'],['3','Accelerate development','Coordinate departments and track project milestones'],['4','Optimise and innovate','Use reporting to improve turnaround and service reach'],['5','Evaluate and plan ahead','Review outcomes and publish next-term priorities']])}</section><section class="card"><h2>50-year horizon</h2><div class="entry"><b>Years 1–5</b><p>Operational commitment and measurable service improvements.</p></div><div class="entry"><b>Years 6–15</b><p>Strategic direction for infrastructure, livelihoods and continuity.</p></div><div class="entry"><b>Years 16–50</b><p>Long-term framework for community resilience and inclusive development.</p></div></section>`,modules.roadmap[2]);
 if(m==='assistant')return frame(title('Office assistant','Drafting and reporting demonstration.')+
  form('assistant','',select('Draft type','kind',['Daily service summary','Department follow-up','Public programme recap'],'Daily service summary')+select('Language','lang',['English','Konkani (Devanagari)','Marathi'],'English'),submit('Generate sample draft','spark'))+
  '<section class="card" data-draft aria-live="polite"><h2>Draft preview</h2><p>Choose a draft type to begin.</p></section>',modules.assistant[2]);
 return frame(title('Contact the constituency office','Sample office information for this prototype.')+`<section class="card stack"><h2>Constituency service desk</h2><p>Demo Ward 01 · Town Centre</p><p>Monday to Friday · 10:00 to 17:00 IST</p><div class="row">${button('Raise a request',route('cases','new'),'plus','primary')}${button('Book an appointment','/citizen/'+route('appointments','new'),'calendar')}</div></section>`,modules.contact[2]);
}
function render(scroll=true){
 exportSets.clear();
 if(realAdmin&&!platformAccess?.allowed){paint(renderPlatformAccess());applyLanguage(appEl);return;}
 if(mobileLogin()){paint(mobileSignIn());applyLanguage(appEl);return;}
 if(mode==='workspaces'){paint(workspacePage());applyLanguage(appEl);return;}
 if(mode==='login'){paint(loginPage());applyLanguage(appEl);document.title=tr('Sign in')+' · InfiJanConnect360';return;}
 if(!app){paint(hub());applyLanguage(appEl);return;}
 if(currentWorkspace&&!privateMeta){
  paint(`<main class="hub stack">${brand()}${title('Private constituency workspace')}${privateError?empty(privateError):'<p>Loading workspace…</p>'}${button('Open workspace directory','https://infijanconnect360-demo.yatinkanekar.chatgpt.site/workspaces/','office')}${info('Use a signed-in account with membership in the selected constituency.')}</main>`);
  return;
 }
 if(!realAdmin&&!currentWorkspace&&mode!=='public'&&roles[loginRole]?.mode!==mode){location.replace(loginHref(mode,location.hash));return;}
 const [requested,a,id]=current();
 const m=roleMenus().includes(requested)?requested:loginRole==='party'?'organisation':'home';
 let body;
 if(m==='home')body=overview();
 else if(m==='work-updates')body=developmentFeed();
 else if(m==='faq')body=faqPage(a,id);
 else if(m==='mla')body=mlaWizard();
 else if(m==='staff')body=staffPage();
 else if(m==='masters')body=masterPage(a,id);
 else if(m==='blood')body=bloodPage(a,id);
 else if(m==='jobs')body=jobsPage(a,id);
 else if(m==='work-profile')body=workProfilePage(a,id);
 else if(m==='reports')body=reportDesk(a,id);
 else if(m==='population')body=population(a,id);
 else if(m==='notifications')body=notificationPage(a,id);
 else if(m==='households')body=householdPage(a,id);
 else if(m==='geography')body=areaPage(a,id);
 else if(m==='people')body=peoplePage(a,id);
 else if(m==='assistance')body=assistancePage(a,id);
 else if(m==='organisation')body=organisationPage(a,id);
 else if(m==='delivery')body=deliveryPage(a,id);
 else if(m==='impact')body=impactPage();
 else if(m==='access'&&currentWorkspace)body=workspaceAccess();
 else if(m==='cases')body=cases(a,id);
 else if(m==='imports')body=imports(a,id);
 else if(m==='outreach')body=outreach(a,id);
 else if(labels[m])body=registry(m,a,id);
 else body=misc(m);
 paint(shell(m,body));
 updateSchemeGuidance();
 refreshAge();
 applyLanguage(appEl);
 document.title=tr(navName(m))+' · '+tr(app.name)+' · InfiJanConnect360';
 if(scroll)window.scrollTo(0,0);
}
const str=(f,name)=>String(f.get(name)||'').trim();
const attachment=(f)=>f.get('attachment')?.size?f.get('attachment').name:'';
const requireValue=(condition,msg)=>{if(!condition)throw Error(msg);};
const activity=(r,text,visibility='Public',name='')=>r.log.push({text,visibility,attachment:name,date:now()});
const finish=(m,a,id,message)=>{go(m,a,id,message);};
function applyCase(kind,id,f){
 if(kind==='case-bulk'&&mode==='office'){
  const queue=data.cases.filter(r=>selectedCases.has(r.id)&&!closed(r));
  const assignee=str(f,'assignee'),note=str(f,'note'),due=str(f,'due');
  requireValue(queue.length&&ownerIsValid(assignee)&&note,'Select requests, an assignee and an assignment note.');
  for(const r of queue){
   r.assignee=assignee;
   if(allowedCase[r.status]?.includes('Assigned'))r.status='Assigned';
   if(due)r.due=due;
   activity(r,f.has('public')?note:'Bulk assigned to '+assignee+'. '+note,f.has('public')?'Public':'Internal');
  }
  audit('Requests bulk assigned',queue.length+' to '+assignee);selectedCases.clear();
  return finish('cases','','','Assigned '+queue.length+' request(s).');
 }
 if(kind==='case-lookup'){
  const ref=str(f,'ref').toUpperCase();
  requireValue(requestVisible().some(x=>x.id===ref),'No demo request matches that reference.');
  return finish('cases','view',ref,'');
 }
 if(kind==='case-new'){
  const r={id:uid('JC'),status:'Acknowledged',priority:str(f,'priority')||'Normal',actor:isCitizen?'citizen':'staff',log:[],assignee:'Unassigned',attachment:attachment(f)};
  for(const k of ['title','category','locality','description']){r[k]=str(f,k);requireValue(r[k],k+' is required.');}
  for(const k of ['intake','landmark','parent','reply'])r[k]=str(f,k);
  requireValue(masterOptions('caseCategories').includes(r.category),'Choose a case category from the master register.');
  requireValue((isCitizen?['Citizen app','Web portal']:masterOptions('intake')).includes(r.intake),'Choose an intake channel.');
  const linked=str(f,'residentId').toUpperCase();
  if(linked){const person=getPerson(linked);requireValue(person&&!archived(person),'Select a citizen reference in this workspace.');r.residentId=person.id;}
  if(isCitizen)r.residentId=demoResident;
  const assigned=str(f,'assignee');
  if(!isCitizen&&assigned&&assigned!=='Unassigned'){
   requireValue(ownerIsValid(assigned),'Select a case owner from the user master.');
   r.assignee=assigned;r.status='Assigned';
  }
  r.date=today();
  activity(r,'Request received and acknowledgement issued.');
  data.cases.unshift(r);audit('Request acknowledged',r.id);
  return finish('cases','view',r.id,'Request submitted. Your reference is '+r.id+'.');
 }
 const r=requestVisible().find(x=>x.id===id);
 requireValue(r,'Open an available request first.');
 if(kind==='case-edit'&&mode==='office'){
  const status=str(f,'status'), resolution=str(f,'resolution'), department=str(f,'department')==='Not assigned'?'':str(f,'department'), assignee=str(f,'assignee'), note=str(f,'note');
  requireValue([r.status,...(allowedCase[r.status]||[])].includes(status),'Choose an available transition.');
  requireValue(status!=='Assigned'||assignee!=='Unassigned','Select an assignee.');
  requireValue(assignee==='Unassigned'||ownerIsValid(assignee,r.assignee),'Select a case owner from the user master.');
  requireValue((status!=='Referred'||department)&&(!department||masterOptions('departments',r.department).includes(department)),'Enter the department for this referral.');
  requireValue(!closed({status})||resolution,'Enter a resolution outcome.');
  requireValue(note,'Enter an update note.');
  if(closed({status})&&!closed(r))r.resolvedAt=today();
  const linked=str(f,'residentId').toUpperCase();
  if(linked){const person=getPerson(linked);requireValue(person&&!archived(person),'Select a citizen reference in this workspace.');r.residentId=person.id;}
  const prev=r.status;
  for(const k of ['status','priority','assignee','due','department','departmentRef','resolution'])r[k]=str(f,k);
  r.department=department;
  activity(r,(prev===status?'':prev+' to '+status+'. ')+note,str(f,'visibility'),attachment(f));
  audit('Request updated',id+' · '+status);
 }else if(kind==='case-field'&&mode==='field'){
  requireValue(str(f,'note'),'Enter field observations.');
  activity(r,str(f,'outcome')+' · '+str(f,'note'),'Internal',attachment(f));
  audit('Field verification submitted',id);
 }else if(kind==='case-feedback'&&isCitizen&&closed(r)){
  r.feedback={rating:str(f,'rating'),note:str(f,'note')};
  activity(r,'Resolution feedback submitted.');
  audit('Citizen feedback received',id);
 }
 return finish('cases','view',id,'Update saved.');
}
function saveRecord(formEl,id,f){
 const m=formEl.dataset.module, currentRow=data[m].find(x=>x.id===id);
 requireValue(currentRow?canEdit(m,currentRow):canWrite(m),'This role cannot update that record.');
 const r={...currentRow,id:id||uid(m.slice(0,3).toUpperCase()),actor:currentRow?.actor||(isCitizen?'citizen':'staff')};
 for(const k of ['title','description','owner','locality','date','time','milestone','related'])r[k]=str(f,k);
 requireValue(r.title&&r.description&&r.owner,'Complete the title, details and owner or meeting type.');
 if(['visits','documents'].includes(m))requireValue(ownerIsValid(r.owner,currentRow?.owner),'Select an owner from the user master.');
 if(m==='projects')requireValue(masterOptions('departments',currentRow?.owner).includes(r.owner),'Choose an owning department.');
 if(m==='appointments'&&mode==='office'){
  const coordinator=str(f,'assignedTo');
  requireValue(coordinator==='Unassigned'||ownerIsValid(coordinator,currentRow?.assignedTo),'Select an appointment coordinator.');
  r.assignedTo=coordinator==='Unassigned'?'':coordinator;
 }
 if(m==='tasks'){
  requireValue(ownerIsValid(r.owner,currentRow?.owner),'Select a task owner from the user master.');
  Object.assign(r,fields(f,['taskType','linkedRecord']));
  requireValue(masterOptions('taskTypes',currentRow?.taskType).includes(r.taskType),'Choose a task type from the master register.');
 }
 if(m==='programmes'){
  const category=str(f,'programmeCategory')||currentRow?.programmeCategory;
  requireValue(masterOptions('programmeCategories',currentRow?.programmeCategory).includes(category),'Choose a programme category from the master register.');
  r.programmeCategory=category;
 }
 r.status=str(f,'status')||currentRow?.status||statuses[m][0]; r.progress=f.has('progress')?Number(str(f,'progress')):currentRow?.progress||0;
 if(m==='projects'&&!f.has('milestone'))r.milestone=currentRow?.milestone;
 for(const [,key,type] of recordFields[m]){
  if(!f.has(key))continue;
  const v=str(f,key);
  r[key]=type==='number'&&v!==''?Number(v):v;
 }
 requireValue(m!=='projects'||!r.budget||Number(r.spent||0)<=Number(r.budget),'Recorded spend cannot exceed the approved budget.');
 requireValue(m!=='programmes'||!r.capacity||!r.registrations||r.registrations<=r.capacity,'Registrations cannot exceed programme capacity.');
 requireValue(m!=='programmes'||!r.attendance||!r.registrations||r.attendance<=r.registrations,'Attendance cannot exceed the registration count.');
 if(m==='projects'&&r.status==='Completed')r.progress=100;
 r.attachment=attachment(f)||currentRow?.attachment;
 if(['schemes','programmes'].includes(m))assignVideo(r,f);
 if(currentRow) data[m][data[m].indexOf(currentRow)]=r; else data[m].unshift(r);
 if(m==='visits'&&r.related&&r.related!=='No request'){
  const c=data.cases.find(x=>x.id===r.related);
  if(c)activity(c,'Field visit '+r.id+' · '+r.status+' · '+r.description,'Internal',r.attachment);
 }
 audit(id?'Record updated':'Record created',r.id+' · '+r.title);
 return finish(m,'view',r.id,'Saved successfully.');
}
async function handleImport(kind,id,f){
 const feed=str(f,'feed'), locality=str(f,'locality'), version=str(f,'version');
 if(kind==='import-connect'){
  data.connections[feed]={method:str(f,'method'),cadence:version,label:str(f,'title'),locality};
  audit('Demo connector configured',feed+' · '+locality);
  return finish('imports','','','Demo connector settings saved.');
 }
 if(['import-new','import-sync'].includes(kind)){
  requireValue(sources[feed]&&locality&&version,'Enter the source release and geography.');
  const upload=f.get('attachment'), sync=kind==='import-sync', sample=f.has('sample');
  requireValue(sync||sample||upload?.size,'Choose a file or select the built-in sample.');
  const parsed=sync||sample?{manual:false,rows:demoRows(feed)}:await readBatch(upload);
  const r={id:uid('IMP'),feed,locality,version,title:feed+' · '+version,method:sync?str(f,'method'):sample?'Sample fixture':upload.name.split('.').pop().toUpperCase()+' upload',filename:!sample&&!sync?upload.name:'',date:today(),status:parsed.manual?'Needs mapping':'Review',rows:parsed.rows};
  r.sourceDate=str(f,'sourceDate');r.sourceRef=str(f,'sourceRef');r.intent=str(f,'intent');
  r.changes=classify(r,r.rows);
  data.batches.unshift(r);audit('Source batch staged',r.id+' · '+feed);
  return finish('imports','view',r.id,parsed.manual?'PDF staged. Map the records for review.':'Batch validated and staged for review.');
 }
 const r=data.batches.find(x=>x.id===id);
 requireValue(r,'Open a source batch first.');
 if(kind==='import-map'&&r.status==='Needs mapping'){
  const values=str(f,'mapping').split(/\r?\n/).filter(Boolean).map(line=>{const comma=line.indexOf(',');return {ref:line.slice(0,Math.max(0,comma)).trim(),value:comma<0?'':line.slice(comma+1).trim()};});
  requireValue(values.length&&values.length<=250,'Enter between 1 and 250 mapped rows.');
  r.rows=values;r.changes=classify(r,values);r.status='Review';audit('PDF rows mapped',id);
  return finish('imports','view',id,'Rows mapped and ready for review.');
 }
 requireValue(r.status==='Review'&&f.has('confirmed')&&str(f,'note'),'Confirm the review and enter a note.');
 r.note=[r.reviewNote,str(f,'note')].filter(Boolean).join(' / ');
 if(str(f,'decision')==='Reject batch'){r.status='Rejected';audit('Source batch rejected',id);return finish('imports','view',id,'Batch rejected.');}
 r.changes=classify(r,r.rows);
 const valid=r.changes.filter(x=>['New','Update'].includes(x.kind));
 requireValue(valid.length,'No new valid rows remain. Review the batch or reject it.');
 if(r.feed==='Death')for(const event of valid){
  const contact=data.contacts.find(x=>x.id===event.ref);
  if(contact) contact.inactive=true;
  const resident=data.directory.find(x=>x.owner==='Service register'&&x.title.endsWith(event.ref));
  if(resident)resident.status='Deceased';
 }
 if(r.feed==='Birth')for(const event of valid){
  const existing=data.directory.find(x=>x.title==='Registration '+event.ref);
  if(existing)existing.description=event.value;else data.directory.unshift({id:uid('DIR')+'-'+valid.indexOf(event),title:'Registration '+event.ref,owner:'Service register',locality:r.locality,status:'Pending verification',description:event.value,date:today()});
 }
 r.status='Approved';audit('Source batch approved',id+' · '+valid.length+' accepted');
 return finish('imports','view',id,'Approved '+valid.length+' valid record(s).');
}
function handleCampaign(kind,id,f){
 const old=data.campaigns.find(x=>x.id===id);
 if(kind==='campaign'){
  requireValue(!old||old.status==='Draft','Only drafts can be edited.');
  const r={id:id||uid('MSG'),status:'Draft',channels:f.getAll('channel')};
  for(const k of ['title','audience','language','template','date','time','message','purpose','reference','serviceLink'])r[k]=str(f,k);
  requireValue(r.channels.length&&r.title&&r.message,'Enter a title and message and select a channel.');
  if(old)data.campaigns[data.campaigns.indexOf(old)]=r;else data.campaigns.unshift(r);
  audit('Notice draft saved',r.id);
  return finish('outreach','view',r.id,'Draft saved. Review the audience to approve it.');
 }
 requireValue(old&&f.has('confirmed'),'Confirm that you reviewed the notice.');
 if(kind==='campaign-review'&&old.status==='Draft'){
  old.status='Approved';audit('Notice approved',id);
  return finish('outreach','view',id,'Approved. Use Simulate dispatch to test the delivery workflow.');
 }
 if(kind==='campaign-dispatch'&&old.status==='Approved'){
  old.counts=Object.fromEntries(Object.entries(audience(old)).map(([c,counts])=>[c,{...counts,sent:Math.max(0,counts.eligible-1),failed:counts.eligible?1:0}]));
  old.status='Simulated delivery';audit('Notice delivery simulated',id);
  return finish('outreach','view',id,'Simulated delivery complete. Channel results are below.');
 }
 if(kind==='campaign-retry'&&old.status==='Simulated delivery'){
  for(const [ch,counts] of Object.entries(old.counts)){
   const eligible=audience(old)[ch].eligible;
   counts.sent+=Math.min(counts.failed,Math.max(0,eligible-counts.sent));
   counts.failed=0;
  }
  audit('Failed deliveries retried in demo',id);
  return finish('outreach','view',id,'Retry completed in the demo.');
 }
}
appEl.addEventListener('submit',async ev=>{
 const formEl=ev.target.closest('[data-form]');if(!formEl)return;
 ev.preventDefault();
 const f=new FormData(formEl,ev.submitter),kind=formEl.dataset.form,id=formEl.dataset.id;
 const error=formEl.querySelector('[data-error]');
 const trigger=ev.submitter;
 if(trigger)trigger.disabled=true;
 if(error)error.hidden=true;
 try {
  if(kind==='create-workspace'){
   await workspaceApi('','POST',fields(f,['name','assembly']));
   return loadWorkspaceDirectory();
  }
  if(['workspace-grant','workspace-revoke'].includes(kind)){
   await workspaceApi('/'+encodeURIComponent(currentWorkspace)+'/members','POST',fields(f,['email','role']));
   return updateMembers();
  }
  if(currentWorkspace&&privateError)throw Error('Reload the workspace before editing.');
  if(kind==='archive-record')return removeRecord(formEl.dataset.recordModule,id,f);
  if(kind==='simulate-delivery')return saveDelivery(f);
  if(kind==='faq-save')return await saveFaq(id,f);
  if(kind==='master-save')return saveMaster(id,f);
  if(kind.startsWith('blood-'))return saveBlood(kind,id,f);
  if(kind.startsWith('job-'))return saveJob(kind,id,f);
  if(kind==='work-save')return saveWorkProfile(id,f);
  if(kind==='mla-step')return await nextMla(f);
  if(kind==='programme-recap')return await saveRecap(id,f);
  if(kind==='people-save')return await saveProfile(id,f);
  if(kind==='household-connection')return saveConnection(id,f);
  if(kind==='work-progress'||kind==='work-review')return saveWorkProgress(kind,id,f);
  if(['area-save','assistance-save','team-save'].includes(kind))return saveOps(kind,id,f);
  if(kind==='demo-login'){
   requireValue(str(f,'username').toLowerCase()===demos.username&&str(f,'password')===demos.password,'Use the sample username and password, or choose Use sample sign-in.');
   return loginAs(str(f,'role'),f.has('remember'),str(f,'workspace'));
  }
  if(kind==='roll-scan')return showOcrInstructions();
  if(kind==='roll-stage')return stageRoll(f);
  if(kind==='office-notice'||kind==='notification-preferences')return saveOfficeNotice(kind,id,f,str(f,'decision'));
  if(kind.startsWith('household-'))return saveHousehold(kind,id,f);
  if(kind.startsWith('case-'))return applyCase(kind,id,f);
  if(kind==='record')return saveRecord(formEl,id,f);
  if(kind.startsWith('import-'))return await handleImport(kind,id,f);
  if(kind.startsWith('campaign'))return handleCampaign(kind,id,f);
  if(kind==='programme-register'){
   const r=data.programmes.find(x=>x.id===id);
   requireValue(r&&str(f,'name'),'Enter a sample participant name.');
   r.registrations=(r.registrations||0)+1;audit('Programme interest registered',id);
   return finish('programmes','view',id,'Demo registration received.');
  }
  if(kind==='preferences'){
   for(const c of channels)data.preferences[c]=f.has(c);
   const contact=data.contacts.find(x=>x.id==='R-001');
   if(contact)contact.opt=channels.filter(c=>data.preferences[c]);
   audit('Demo contact preferences updated','R-001');
   return finish('services','','','Preferences saved.');
  }
  if(kind==='assistant'){
   const type=str(f,'kind'),lang=str(f,'lang'),pending=projected(data.cases).length,resolved=data.cases.filter(closed).length;
   const texts={
    English:[`The office has ${pending} open requests and ${resolved} resolved requests in the demo. Please review outstanding assignments before the next check-in.`,`Please confirm the latest progress on open referrals and share an expected completion date with the constituency office.`,`The constituency demo lists ${data.programmes.length} community programmes. Please confirm participation figures before the public update.`],
    'Konkani (Devanagari)':[`कार्यालयांत ${pending} विनंत्यो प्रलंबित आसात आनी ${resolved} विनंत्यो सुटल्यात.`,'प्रलंबित प्रकरणांची सद्यस्थिती आनी अपेक्षित तारीख कार्यालयाक कळयात.',`नमुना यादींत ${data.programmes.length} समाज कार्यक्रम आसात. उपस्थीतीची माहिती तपासात.`],
    Marathi:[`कार्यालयात ${pending} विनंत्या प्रलंबित आहेत आणि ${resolved} विनंत्या निकाली निघाल्या आहेत.`,'प्रलंबित प्रकरणांची सद्यस्थिती आणि अपेक्षित पूर्णत्वाची तारीख कार्यालयाला कळवा.',`नमुना यादीत ${data.programmes.length} सामुदायिक कार्यक्रम आहेत. उपस्थितीची आकडेवारी तपासा.`]
   };
   const idx=['Daily service summary','Department follow-up','Public programme recap'].indexOf(type);
   document.querySelector('[data-draft]').innerHTML=`<h2>${e(type)}</h2><p>${e(texts[lang][idx])}</p><small>Template-generated draft · Staff review required</small>`;
  }
 }catch(err){
  if(error){error.textContent=err.message;error.hidden=false;}
 }finally{
  if(trigger)trigger.disabled=false;
 }
});
appEl.addEventListener('toggle',ev=>{
 const d=ev.target;
 if(!(d instanceof HTMLDetailsElement)||!d.matches('[data-video]')||!d.open)return;
 const target=d.querySelector('[data-video-slot]'), id=youtubeId(d.dataset.video);
 if(!target||target.childElementCount||!id)return;
 const player=document.createElement('iframe');
 player.src='https://www.youtube-nocookie.com/embed/'+id;
 player.title=d.dataset.videoTitle||'YouTube video';
 player.referrerPolicy='strict-origin-when-cross-origin';
 player.allow='encrypted-media; picture-in-picture';player.allowFullscreen=true;
 target.append(player);
},true);
appEl.addEventListener('click',ev=>{
 const editor=ev.target.closest('[data-editor]');if(editor){editTaskText(editor);return;}
 if(ev.target.closest('[data-wizard-back]')){if(wizardStep){wizardStep--;render();}else go('mla');return;}
 const revoke=ev.target.closest('[data-revoke]');
 if(revoke){workspaceApi('/'+encodeURIComponent(currentWorkspace)+'/members?email='+encodeURIComponent(revoke.dataset.revoke),'DELETE').then(updateMembers).catch(err=>{privateError=err.message;render(false);});return;}
 const quick=ev.target.closest('[data-quick-login]');
 if(quick){const f=new FormData(quick.closest('form'));loginAs(str(f,'role'),f.has('remember'),str(f,'workspace'));return;}
 const password=ev.target.closest('[data-show-password]');
 if(password){const field=password.closest('form').elements.password;const show=field.type==='password';field.type=show?'text':'password';password.textContent=tr(show?'Hide password':'Show password');password.setAttribute('aria-pressed',String(show));return;}
 if(ev.target.closest('[data-sign-out]')){if(realAdmin){location.assign('/signout-with-chatgpt?return_to=%2Fadmin%2F');return;}if(currentWorkspace){location.assign('/signout-with-chatgpt?return_to=%2Fworkspaces%2F');return;}endRole();location.assign(loginHref(mode));return;}
 if(ev.target.closest('[data-roll-reveal]')){rollShowFields=!rollShowFields;render(false);return;}
 const noticeRead=ev.target.closest('[data-read-notice]');
 if(noticeRead){data.readNotices[noticeRead.dataset.readNotice]=true;persist();render(false);return;}
 if(ev.target.closest('[data-read-all]')){for(const n of noticeFeed(data))data.readNotices[n.key]=true;persist();render(false);return;}
 const download=ev.target.closest('[data-download]');
 if(download){
  const doc=exportSets.get(download.dataset.download);if(!doc)return;
  const filename='InfiJanConnect360_'+(doc.name||doc.title||'Report').replace(/[^a-zA-Z0-9]+/g,'_').replace(/^_|_$/g,'');
  if(download.dataset.type==='csv')csvFile(filename,doc.columns,doc.rows);
  else pdfFile(filename,{title:doc.name||doc.title,...doc});
  return;
 }
 const page=ev.target.closest('[data-list][data-page]');
 if(page){(filters[page.dataset.list]??={}).page=Number(page.dataset.page);render(false);return;}
 if(ev.target.closest('[data-clear-selection]')){selectedCases.clear();render(false);return;}
 const reset=ev.target.closest('[data-reset]');
 if(reset){delete filters[reset.dataset.reset];render(false);return;}

});
function filterEvent(ev){
 const {filter:key,field}=ev.target.dataset;
 if(!key||!field)return;
 const f=filters[key]??={};
 f.advanced=Boolean(ev.target.closest('.advancedFilters'))||f.advanced;
 f[field]=ev.target.value;
 f.page=1;
 const cursor=ev.target.selectionStart;
 render(false);
 const n=appEl.querySelector('[data-filter="'+key+'"][data-field="'+field+'"]');
 n?.focus();
 if(cursor!=null)n?.setSelectionRange(cursor,cursor);
}
appEl.addEventListener('input',ev=>{if(ev.target.matches('[data-task-editor]'))renderTaskPreview(ev.target);if(ev.target.dataset.field==='q')filterEvent(ev);if(ev.target.name==='residentId')updateSchemeGuidance();});
appEl.addEventListener('change',ev=>{
 if(ev.target.hasAttribute('data-language')){const active=ev.target.value;const role=appEl.querySelector('[name=role]')?.value;setLanguage(active);render(false);const next=appEl.querySelector('[name=role]');if(role&&next)next.value=role;appEl.querySelector('[data-language]')?.focus();return;}
 if(ev.target.name==='scheme')updateSchemeGuidance();
 if(ev.target.name==='dob')refreshAge();
 const id=ev.target.dataset.pickCase;
 if(id){
  if(ev.target.checked)selectedCases.add(id);else selectedCases.delete(id);
  render(false);
  appEl.querySelector('[data-pick-case="'+id+'"]')?.focus();
  return;
 }
 if(ev.target.dataset.field!=='q')filterEvent(ev);
});
window.addEventListener('hashchange',()=>{if(app){const [menu,view]=current();if(menu!=='imports'||!['scan','scan-review'].includes(view)){rollDraft=null;rollShowFields=false;}render();toast='';}});
window.addEventListener('storage',ev=>{if(ev.key===DB&&ev.newValue){try{if(currentWorkspace)return;data=layerCommunity(openScoped(JSON.parse(ev.newValue)),{privateSpace:!!demoWorkspaces[demoWorkspace]?.custom});if(!appEl.querySelector('form:focus-within'))render(false);}catch{}}});
function controls(key,list,opts={}){
 const f=filters[key]||{};
 const limit=Number(f.size)||15;
 const count=list.length;
 const pages=Math.max(1,Math.ceil(count/limit));
 const page=Math.min(Math.max(1,f.page||1),pages);
 const start=(page-1)*limit;
 const slice=list.slice(start,start+limit);
 const sizes=[15,30,60];
 const btn=(value,label,disabled=false)=>`<button type="button" class="btn" data-list="${key}" data-page="${value}" aria-label="${label}" ${disabled?'disabled':''}>${label}</button>`;
 const foot=`<div class="list-footer row between"><small>${count?number(start+1)+'–'+number(Math.min(start+limit,count)):'0'} of ${number(count)} · Page ${page} of ${number(pages)}</small><div class="row">${btn(page-1,'Previous',page===1)}${btn(page+1,'Next',page===pages)}<select data-filter="${key}" data-field="size" aria-label="Rows per page">${sizes.map(n=>`<option value="${n}" ${n===limit?'selected':''}>${n} rows</option>`).join('')}</select></div></div>`;
 if(opts.capture)exportSets.set(key,{name:opts.capture,columns:opts.columns,rows:list.map(opts.serialize)});
 return {slice,foot};
}
function filterInput(key,field,label,values,value=''){
 return `<select data-filter="${key}" data-field="${field}" aria-label="${e(label)}"><option value="">${e(label)}</option>${values.map(x=>{const [id,name]=Array.isArray(x)?x:[x,x];return `<option value="${e(id)}" ${id===value?'selected':''}>${e(name)}</option>`;}).join('')}</select>`;
}
function exportButtons(key,label=''){
 return `<div class="toolbar" aria-label="${e(label||'Download options')}"><button class="btn" type="button" data-download="${key}" data-type="pdf">${icon('file')} PDF</button><button class="btn" type="button" data-download="${key}" data-type="csv">${icon('download')} CSV</button></div>`;
}
function docAction(key,label,content){
 exportSets.set(key,{name:label,...content});
 return `<button class="btn" type="button" data-download="${key}" data-type="pdf">${icon('file')} ${e(label)}</button>`;
}
function metricTiles(metrics){
 return `<div class="metricGrid">${metrics.map(([name,value])=>`<div class="metric"><strong>${e(value)}</strong><small>${e(name)}</small></div>`).join('')}</div>`;
}
function reportDesk(action,key){
 const options=reportSets[mode]||[];
 const selected=options.find(x=>x[0]===key)||options[0];
 const f=filters.reports||{};
 const invalid=f.from&&f.to&&f.from>f.to;
 const r=reportFor(selected[0],data,f);
 if(invalid){r.rows=[];r.metrics=[];}
 const pager=controls('reports',r.rows);
 const titleText=selected[1];
 const scope=[f.ward||'All 30 demo wards',f.from?'From '+format(f.from):'',f.to?'Through '+format(f.to):''].filter(Boolean).join('  /  ');
 exportSets.set('role-report',{name:titleText,subtitle:scope,...r});
 const dateBox=(field,label)=>`<label>${label}<input type="date" data-filter="reports" data-field="${field}" value="${e(f[field]||'')}"></label>`;
 return frame(title('Reports & documents','Review and export the information available to this role.',exportButtons('role-report'))+
  `<section class="card stack"><div class="viewSwitch row report-tabs">${options.map(([id,name])=>`<a href="${route('reports','view',id)}" ${id===selected[0]?'aria-current="page"':''}>${e(name)}</a>`).join('')}</div><div class="report-controls"><label>Ward${filterInput('reports','ward','All wards',localities,f.ward)}</label>${dateBox('from','From date')}${dateBox('to','Through date')}<button class="btn" type="button" data-reset="reports">${icon('sync')} Reset filters</button></div>${invalid?'<p class="error">Choose a through date on or after the from date.</p>':''}</section>`+
  metricTiles(r.metrics)+`<section class="card"><div class="surfaceTitle"><div><h2>${e(titleText)}</h2><small>${e(scope)}</small></div></div>${r.description?`<p>${e(r.description)}</p>`:''}${r.rows.length?table(r.columns,pager.slice.map(row=>row.map(e))):'<p>No records matched these filters.</p>'}${pager.foot}</section>`,
  'Choose a report for this role, then set a ward and date range. PDF and CSV use the full filtered result. Each report uses the current sample records in this browser.');
}
function population(action,id){
 const tab=['ward','polling','residents'].includes(action)?action:'ward';
 const f=filters['population-'+tab]||{};
 const w=wards.find(x=>x.id===id);
 const view=`<div class="viewSwitch row">${[['ward','Ward profiles'],['polling','Polling parts'],['residents','Resident register']].map(([k,n])=>`<a href="${route('population',k)}" ${k===tab?'aria-current="page"':''}>${n}</a>`).join('')}</div>`;
 if(action==='resident'){
  const r=resident(Number(id));
  if(!r)return frame(title('Sample resident unavailable')+button('Back to register',route('population','residents'),'people'),modules.population[2]);
  const details=[['Reference',r.id],['Ward',r.locality],['Zone',r.zone],['Household',r.household],['Age band',r.age],['Data type','Synthetic demonstration']];
  return frame(title(r.title,r.id)+`<section class="card stack"><div class="formgrid">${details.map(([k,v])=>item(k,v)).join('')}</div><p>Household members share the fictional household reference. Search this reference to see the associated sample entries.</p></section>`+button('Back to resident register',route('population','residents'),'people'),modules.population[2]);
 }
 if(action==='view'&&w){
  const rows=[['Population',number(w.population)],['Households',number(w.households)],['Sample electoral roll',number(w.electors)],['Polling parts',w.parts]];
  const focus=reportFor('ward',data,{ward:w.name});
  return frame(title(w.name,w.zone+' service zone',docAction('ward-profile','Ward profile PDF',{title:w.name,columns:focus.columns,rows:focus.rows,metrics:rows.slice(0,3)}))+
   metricTiles(rows)+`<section class="card"><h2>Polling parts</h2>${table(['Part','Facility','Sample electors'],pollingParts.filter(x=>x.ward===w.name).map(r=>[e(r.id),e(r.title),number(r.electors)]))}</section>`+
   button('Back to ward profiles',route('population','ward'),'map'),modules.population[2]);
 }
 let body='';
 if(tab==='residents'){
  const key='population-residents';
  const list=residents(f.ward,f.q);
  const pg=controls(key,list);
  body=`<section class="card stack"><div class="filters"><input data-filter="${key}" data-field="q" aria-label="Search synthetic resident register" placeholder="RES-150000 or H-01-0001" value="${e(f.q||'')}">${filterInput(key,'ward','All 30 wards',localities,f.ward)}<button type="button" class="btn" data-reset="${key}">${icon('sync')} Reset</button></div>${list.length?table(['Reference','Synthetic resident','Locality','Household','Age band','Action'],pg.slice.map(n=>{const r=resident(n);return [e(r.id),e(r.title),e(r.locality),e(r.household),e(r.age),act('View '+r.id,route('population','resident',String(n)),'view')];})):'<p>No matching sample residents.</p>'}${pg.foot}</section>`;
 }else if(tab==='polling'){
  const key='population-polling';
  const r=reportFor('polling',data,{ward:f.ward});
  const pg=controls(key,r.rows);
  exportSets.set(key,{name:'Polling-part summary',subtitle:f.ward||'All 30 demo wards',...r});
  body=`<section class="card stack"><div class="surfaceTitle"><h2>Polling-part register</h2>${exportButtons(key)}</div><div class="filters">${filterInput(key,'ward','All 30 wards',localities,f.ward)}</div>${table(r.columns,pg.slice.map(row=>row.map(e)))}${pg.foot}</section>`;
 }else{
  const key='population-ward';
  const list=wards.filter(x=>(!f.zone||x.zone===f.zone)&&(!f.q||x.name.toLowerCase().includes(f.q.toLowerCase())));
  const pg=controls(key,list);
  const serialize=(r)=>[r.name,r.zone,r.population,r.households,r.electors,r.parts];
  const headers=['Ward','Zone','Population','Households','Demo electors','Polling parts'];
  exportSets.set(key,{name:'Ward population profiles',columns:headers,rows:list.map(serialize)});
  body=`<section class="card stack"><div class="surfaceTitle"><h2>Ward profiles</h2>${exportButtons(key)}</div><div class="filters"><input data-filter="${key}" data-field="q" aria-label="Search ward profiles" placeholder="Find a ward" value="${e(f.q||'')}">${filterInput(key,'zone','All service zones',['North','Central','South'],f.zone)}</div>${table([...headers,'Actions'],pg.slice.map(r=>[...serialize(r).map(x=>typeof x==='number'?number(x):e(x)),act('View '+r.name,route('population','view',r.id),'view')]))}${pg.foot}</section>`;
 }
 return frame(title('Constituency population','Explore the synthetic population model, household references and electoral aggregates.')+
  metricTiles([['Residents',number(totalPopulation)],['Households',number(totalHouseholds)],['Wards',wards.length],['Polling parts',pollingParts.length],['Sample electoral roll',number(totalElectors)]])+view+body,modules.population[2]);
}
const recordFields={
 projects:[['Funding source','funding'],['Approved budget (INR)','budget','number'],['Recorded spend (INR)','spent','number'],['Contractor / implementing partner','contractor'],['Approval reference','reference'],['Completion target','target','date']],
 programmes:[['Venue','venue'],['Capacity','capacity','number'],['Registrations','registrations','number'],['Attendance','attendance','number'],['Partner / organiser','partner'],['Start time','time','time']],
 schemes:[['Eligibility','eligibility'],['Required documents','requirements'],['Department','department'],['Application reference / link','reference'],['Application deadline','target','date']],
 directory:[['Register or asset reference','reference'],['Service landmark','landmark'],['Custodian','department'],['Verification date','target','date']],
 appointments:[['Venue / meeting link','venue'],['Appointment duration','duration'],['Case reference','reference'],['Accessibility requirement','accommodation']],
 tasks:[['Priority','priority',['Normal','High','Urgent']],['Related service reference','reference'],['Expected outcome','outcome'],['Review owner','department','user']],
 visits:[['Visit type','visitType',['Verification','Follow-up','Progress inspection','Outreach']],['Landmark','landmark'],['Evidence checklist','checklist'],['Verification outcome','outcome'],['Next review date','target','date']],
 documents:[['Direction','direction',['Received','Issued']],['Classification','classification',['Internal','Public document']],['Dispatch or receipt reference','reference'],['Correspondent / department','department']],
 tenants:[['Workspace identifier','reference'],['Administrative scope','scope',['Constituency','Municipal ward','Community helpdesk']],['Primary contact role','department'],['Access review date','target','date']],
 access:[['Grant scope','scope',['Workspace','Ward','Assigned records only']],['Approved by role','department'],['Review date','target','date'],['Grant reference','reference']]
};
function advancedRecord(m,r){
 return `<fieldset class="wide"><legend>${e(m==='projects'?'Funding and delivery':m==='appointments'?'Booking details':'Operational details')}</legend><div class="formgrid">${recordFields[m].map(([label,key,type])=>type==='user'?ownerSelect(label,key,r?.[key],false):Array.isArray(type)?select(label,key,['Not specified',...type],r?.[key]||'Not specified',false):textField(label,key,r?.[key],{type:type||'text',required:false,extra:type==='number'?'min="0" max="10000000000" step="1"':'maxlength="250"'})).join('')}</div></fieldset>`;
}
function recordDetails(m,r){
 return recordFields[m].filter(([label,k])=>!isCitizen||['venue','eligibility','requirements','duration','partner'].includes(k)).filter(([,k])=>r[k]!==undefined&&r[k]!=='').map(([label,k,type])=>item(label,type==='date'?format(r[k]):type==='number'?number(r[k]):type==='user'?ownerLabel(r[k]):r[k])).join('');
}
function listingToolbar(key,options){
 const f=filters[key]||{};
 const optionsFor=(keyName)=>({
  priority:['Normal','High','Urgent'],owner:activeUsers().map(x=>[x.id,x.name+' · '+x.role]),language:['English','Konkani','Marathi','Hindi','Kannada','Tulu'],channel:['WhatsApp','SMS','Email','In-app','Office desk','Field referral','Citizen request'],category:[...masterOptions('caseCategories'),...masterOptions('programmeCategories'),...Object.keys(schemeTypes)],department:masterOptions('departments'),employment:masterOptions('employment'),taskType:masterOptions('taskTypes'),industry:masterOptions('industries'),bloodGroup:donorGroups,workSituation:masterOptions('workSituations'),skill:masterOptions('skills'),type:[...teamTypes,...levels,'Polling part','Local body ward'],booth:pollingParts.map(x=>x.id)
 }[keyName]||[]);
 const activeExtra={cases:['priority','owner','category','department'],people:['language','booth','owner'],geography:['type'],assistance:['priority','owner','category','channel','booth'],organisation:['type','owner'],delivery:['channel'],outreach:['channel'],tasks:['priority','owner','taskType'],notifications:['category'],programmes:['owner','category'],jobs:['employment'],blood:['bloodGroup','owner'],'work-profile':['industry','workSituation','skill'],projects:['department'],directory:['owner'],visits:['owner'],appointments:['owner']}[key]||[];
 return `<div class="filters"><input data-filter="${key}" data-field="q" aria-label="Search" placeholder="Search title, reference or ward" value="${e(f.q||'')}">${options?.length?filterInput(key,'status','All statuses',options,f.status):''}${filterInput(key,'ward','All wards',localities,f.ward)}${filterInput(key,'sort','Default order',[['latest','Newest date'],['oldest','Oldest date'],['title','Title A–Z'],['status','Status A–Z']],f.sort)}</div>
 <details class="advancedFilters" ${f.advanced?'open':''}><summary>Advanced search</summary><section><div class="filters">
 ${activeExtra.map(k=>filterInput(key,k,({category:'All categories',taskType:'All task types',employment:'All employment types',industry:'All industries',bloodGroup:'All blood groups',workSituation:'All work situations',skill:'All skills'}[k]||'All '+(k==='priority'?'priorities':k+'s')),optionsFor(k),f[k])).join('')}
 <label>From date<input type="date" data-filter="${key}" data-field="from" value="${e(f.from||'')}"></label><label>Through date<input type="date" data-filter="${key}" data-field="to" value="${e(f.to||'')}"></label>
 <label>Exact reference<input data-filter="${key}" data-field="reference" value="${e(f.reference||'')}"></label></div></section></details>
 <div class="filter-actions row between"><button type="button" class="btn" data-reset="${key}">${icon('sync')} Reset filters</button>${exportButtons(key,'Export listing')}</div>`;
}
function siftAdvanced(key,list){
 const f=filters[key]||{};
 const q=(f.q||'').trim().toLowerCase();
 const day=(r)=>String(r.date||r.start||r.log?.[0]?.date||r.due||'').slice(0,10);
 const facts=(r)=>({priority:[r.priority],owner:[r.owner,r.assignee,r.assignedTo,r.issuer],language:[r.language],channel:[r.channel,r.intake,...(r.channels||[])],type:[r.type,r.level],booth:[r.booth],category:[r.category,r.scheme,r.feed,r.programmeCategory],department:[r.department,key==='projects'?r.owner:''],employment:[r.type],taskType:[r.taskType],industry:[r.sector],bloodGroup:[r.group],workSituation:[r.kind],skill:[...(r.skillTags||[])]});
 const out=list.filter(r=>{
  if(f.status&&f.status!==r.status||f.ward&&![r.locality,r.audience].includes(f.ward))return false;
  if(f.from&&(!day(r)||day(r)<f.from)||f.to&&(!day(r)||day(r)>f.to))return false;
  if(f.reference&&![r.id,r.reference,r.residentId,r.departmentRef].some(x=>String(x||'').toLowerCase()===f.reference.trim().toLowerCase()))return false;
  if(Object.entries(facts(r)).some(([k,v])=>f[k]&&!v.includes(f[k])))return false;
  return !q||[r.title,r.id,r.locality,r.owner,r.category,r.feed,r.department,r.assignee,r.reference,r.detail,ownerLabel(r.owner),ownerLabel(r.assignee),r.facility,r.employer,r.business,r.skills,r.audience,r.residentId,r.household,r.type,r.language].some(x=>String(x||'').toLowerCase().includes(q));
 });
 const rules={latest:(a,b)=>day(b).localeCompare(day(a)),oldest:(a,b)=>day(a).localeCompare(day(b),),title:(a,b)=>String(a.title||'').localeCompare(String(b.title||'')),status:(a,b)=>String(a.status||'').localeCompare(String(b.status||''))};
 return rules[f.sort]?out.sort(rules[f.sort]):out;
}
function reportDoc(titleText,rows,description=''){
 return {title:titleText,subtitle:'InfiJanConnect360  /  Sample document',columns:['Field','Value'],rows,description};
}
function trendPanel(){
 const months=Array.from({length:8},(_,i)=>'2026-'+String(i+5).padStart(2,'0'));
 const stats=months.map(month=>[month,data.cases.filter(x=>(x.date||x.log?.[0]?.date||'').startsWith(month)).length]);
 const max=Math.max(...stats.map(x=>x[1]),1);
 return `<div class="miniBars">${stats.map(([month,value])=>`<div class="bar-row"><span>${e(new Date(month+'-15').toLocaleDateString('en-IN',{month:'short',year:'numeric'}))}</span><div class="meter" role="meter" aria-label="${month} requests" aria-valuemin="0" aria-valuenow="${value}" aria-valuemax="${max}"><i style="width:${Math.round(value*100/max)}%"></i></div><b>${number(value)}</b></div>`).join('')}</div>`;
}

function publicHome(){
 const notices=noticeFeed(data,{publicOnly:true}).slice(0,3).map(n=>({...n,...noticeCopy(n,currentLanguage()),date:n.event}));
 const featured=data.projects.map(publicProjectView).filter(x=>['In progress','Verification'].includes(x.status)).slice(0,3);
 const links=[
 ['Raise a service request','Report a civic issue and receive a tracking reference.',route('cases','new'),'plus'],
 ['Track your request','Check the latest public update using your reference.',route('cases'),'case'],
 ['Book office assistance','Request a consultation or Janata Darbar meeting.','/citizen/#/appointments/new','calendar'],
 ['Find a welfare scheme','See support, documents and helpdesk contacts.',route('services'),'heart']
 ];
 return frame(`<section class="hero publicHero"><div><div class="overline">Public services · Demo constituency</div><h1>Your constituency, within reach.</h1><p>Report a service issue, follow development in your ward, and find community programmes and welfare assistance from one place.</p><div class="row">${button('Raise a request',route('cases','new'),'plus','amber')}${button('Track a request',route('cases'),'case')}</div></div></section>
 <div class="dataRibbon">${[['Residents',number(totalPopulation),'reports'],['Wards',wards.length,'projects'],['Public works',data.projects.length,'projects'],['Community programmes',data.programmes.filter(x=>x.status!=='Draft').length,'programmes']].map(([k,v,m])=>`<a href="${route(m)}"><small>${k}</small><strong>${v}</strong></a>`).join('')}</div>
 <section><h2 class="sectionhead">Constituency services</h2><div class="tiles">${links.map(([n,d,h,i])=>cardLink(n,d,h,i)).join('')}</div></section>
 <div class="split wide-even"><section class="card"><div class="surfaceTitle"><h2>Development in your wards</h2>${button('All works',route('projects'),'map')}</div>${featured.map(r=>`<div class="entry stack"><div class="row between"><b>${e(r.title)}</b>${act('View '+r.title,route('projects','view',r.id),'view')}</div><small>${e(r.locality)} · ${r.progress}% complete</small><div class="meter"><i style="width:${r.progress}%"></i></div></div>`).join('')}</section>
 <section class="card"><div class="surfaceTitle"><h2>Latest service notices</h2>${button('All notices',route('notifications'),'send')}</div>${notices.map(r=>`<div class="entry"><b>${e(r.title)}</b><p>${e(r.message)}</p><small>${format(r.date)}</small></div>`).join('')}</section></div>
 <section class="demoBand stack"><h2>Find your next step</h2><p>Use the service desk for a query, browse public works and programmes, or download a public summary. The records in this public site are fictional.</p><div class="row">${button('Contact the office',route('contact'),'office','amber')}${button('Download public reports',route('reports'),'file')}</div></section>`,modules.home[2]);
}
function officeHome(latest,requests){
 const open=projected(data.cases),due=open.filter(r=>r.due&&r.due<briefingDate);
 const areas=data.cases.reduce((m,r)=>(m[r.locality]=(m[r.locality]||0)+1,m),{});
 const top=Object.entries(areas).sort((a,b)=>b[1]-a[1]).slice(0,8);
 const wardMax=Math.max(...top.map(x=>x[1]),1);
 const command=mode==='command';
 const actions=command?[
 ['Ward brief','Compare population and service performance.','population','people'],['SLA review','Open and overdue cases by department.','reports','clock'],['Development plan','Follow the five-year plan and horizon.','roadmap','map']
 ]:[
 ['Stage a source batch','Upload sample source records for review.','imports','database'],['Assign a request','Work through the prioritised service queue.','cases','case'],['Compose a notice','Review consent and channel delivery.','outreach','send']
 ];
 const shortcuts=actions.filter(x=>roleMenus().includes(x[2]));
 return frame(title(command?'Constituency performance':'Constituency operations',currentWs().name+' · '+(currentWorkspace?'Private workspace':'30 synthetic wards'),`<div class="row">${button('Population explorer',route('population'),'people')}${button('Reports & documents',route('reports'),'file','primary')}</div>`)+
  stats([['Residents',currentWorkspace?number(data.peopleRecords.filter(r=>!r.archived).length):number(totalPopulation),currentWorkspace?'Registered in this workspace':number(totalHouseholds)+' model households','people'],['Open requests',number(open.length),number(due.length)+' past follow-up target','case'],['Resolved or closed',number(data.cases.filter(closed).length),'Across the sample reporting period','check'],['Development works',number(data.projects.length),number(data.projects.filter(r=>r.status==='Completed').length)+' completed','map'],['Community programmes',number(data.programmes.length),'Welfare, health, education and more','calendar']])+
  `<div class="split wide-even"><section class="card"><div class="surfaceTitle"><h2>Monthly requests</h2>${button('Service reports',route('reports','view',command?'sla':'workload'),'chart')}</div>${trendPanel()}</section><section class="card"><div class="surfaceTitle"><h2>Wards with most requests</h2>${button('All wards',route('reports','view','ward'),'map')}</div>${barChart(top.map(([ward,n])=>[ward,n,wardMax]))}</section></div>`+
  `<div class="tiles">${shortcuts.map(([n,d,m,i])=>cardLink(n,d,route(m),i)).join('')}</div><div class="split wide-even">${requests}<section class="card"><div class="surfaceTitle"><h2>Priority follow-up</h2>${button('Request register',route('cases'),'case')}</div>${due.filter(r=>r.priority!=='Normal').slice(0,5).map(r=>`<div class="entry row between">${rowName(r)}${pill(r.priority)}${act('View '+r.id,route('cases','view',r.id),'view')}</div>`).join('')||'<p>No priority cases past the demo target.</p>'}</section></div>`,modules.home[2]);
}

function loginPage(){
 const query=new URLSearchParams(location.search);
 const intended=query.get('app');
 const last=loginRole||signedInRole();
 const defaultRole=Object.keys(roles).find(id=>roles[id].mode===intended)||last||'citizen';
 const available=Object.entries(roles);
 const selector=`<label>Choose your role<select name="role" required>${available.map(([id,r])=>`<option value="${id}" ${id===defaultRole?'selected':''}>${e(tr(r.title))}</option>`).join('')}</select></label>`;
 return `<main class="loginPage"><div class="row between auth-language">${button('All prototypes','/','grid')}${languageControl()}</div>
 <div class="authFrame"><section class="authScene"><div><span class="pill">Demo access</span><h1>Services where people live.</h1><p>One place to follow constituency requests, public works, and household services.</p></div></section>
 <section class="authForm">${brand()}<h2>Sign in</h2><p>Choose a role to explore its workflows. This prototype uses demonstration credentials.</p>
 <form data-form="demo-login">${selector}${workspaceSelect()}${textField('Demo username','username','',{extra:'autocomplete="username" maxlength="30"'})}
 <div class="passwordField">${textField('Demo password','password','',{type:'password',extra:'autocomplete="current-password" maxlength="32"'})}<button type="button" class="btn" data-show-password aria-pressed="false">Show password</button></div>
 ${check('Remember this role on this device','remember')}
 <div class="error" data-error hidden role="alert"></div><div class="row formActions">${submit('Open workspace','shield')}<button class="btn" type="button" data-quick-login>${icon('spark')} Use sample sign-in</button></div></form>
 <details class="authMeta"><summary>Demo access</summary><p><span data-no-translation>demo / JanConnect360</span></p></details>
 ${button('Visit the public website','/public/','globe')}${button('Private SaaS workspaces','https://infijanconnect360-demo.yatinkanekar.chatgpt.site/workspaces/','office')}${signInHelp('Select a sample role and workspace. Use sample sign-in to enter the demonstration.')}</section></div></main>`;
}
function loginHref(appMode='',next=''){
 const q=new URLSearchParams();
 if(appMode)q.set('app',appMode);
 if(next)q.set('next',next);
 return (['citizen','field'].includes(appMode)?'/'+appMode+'/login/':'/login/')+(q.size?'?'+q.toString():'');
}
function loginAs(id,remember,workspace){
 chooseDemo(workspace||demoWorkspace,remember);
 beginRole(id,remember);
 const q=new URLSearchParams(location.search);
 const next=q.get('next')||'';
 const target=roles[id].mode;
 location.assign('/'+target+'/'+(q.get('app')===target&&next.startsWith('#/')?next:''));
}
function notificationIcon(){
 if(!roleMenus().includes('notifications'))return '';
 const unread=mode==='citizen'?noticeFeed(data).filter(n=>!data.readNotices[n.key]).length:0;
 return `<a class="iconbtn" href="${route('notifications')}" aria-label="${e(tr('Notifications'))}" title="${e(tr('Notifications'))}">${icon('bell')}${unread?`<span class="badgeCount">${unread}</span>`:''}</a>`;
}
const noticeCategories=['Office hours','Civic services','Public works','Welfare','Community programmes','Urgent update'];
const noticeIssuers=['MLA Office','Councillor Office'];
function notificationPage(action,id){
 const staff=['office','command'].includes(mode);
 const page=staff?'Office notifications':'Notification inbox';
 const f=filters.notifications||{};
 const r=data.officeNotices.find(x=>x.id===id&&!x.archived);
 if(action==='delete'&&r&&permissionsForDelete('notifications'))return removePage('notifications',r);
 if(staff&&(action==='new'||action==='edit'&&r)){
  const role=roles[loginRole];
  const issuer=role?.issuer==='Councillor Office'?'Councillor Office':r?.issuer||'MLA Office';
  return frame(title(r?'Edit notice':'New notice')+
   form('office-notice',id||'',
    textField('Title','title',r?.title,{wide:true,extra:'maxlength="110"'})+
    select('Office','issuer',role?.issuer==='Councillor Office'?[issuer]:noticeIssuers,issuer)+
    select('Category','category',noticeCategories,r?.category||noticeCategories[0])+
    select('Audience ward','audience',['All wards',...localities],r?.audience||'All wards')+
    select('Language','language',Object.values(languages),languages[r?.language||'en'])+
    textField('Publish date','start',r?.start||today(),{type:'date'})+textField('Publish time (IST)','time',r?.time||'09:00',{type:'time'})+
    select('Repeat','repeat',['Once','Weekly','Monthly'],r?.repeat||'Once')+textField('Repeat through (optional)','end',r?.end,{type:'date',required:false})+
    area('Notice message','message',r?.message)+mediaField(r)+
    `<fieldset class="wide"><legend>Optional translated versions</legend><div class="formgrid">${Object.entries(languages).filter(([key])=>key!=='en').map(([key,label])=>`<details class="wide"><summary lang="${key}">${e(label)}</summary><div class="formgrid">${textField('Translated title','title_'+key,r?.variants?.[key]?.title,{wide:true,required:false,extra:'maxlength="110"'})}${area('Translated message','message_'+key,r?.variants?.[key]?.message,false)}</div></details>`).join('')}</div></fieldset>`,
    `<button class="btn" type="submit" name="decision" value="draft">${icon('file')} Save draft</button><button class="btn primary" type="submit" name="decision" value="publish">${icon('send')} Publish notice</button>`+cancel('notifications')),
    'Select a ward or all wards, a release time in IST, and whether the notice repeats. The citizen inbox reads the latest eligible occurrence. Enter an optional translated title and message together.');
 }
 if(staff&&r&&action==='view'){
  const copy=noticeCopy(r,currentLanguage());
  return frame(title(copy.title,r.id,button('Edit notice',route('notifications','edit',id),'edit','primary'))+
   `<section class="card stack"><div class="row">${pill(r.status)}<span class="minor">${e(r.issuer)}</span></div><p data-no-translation>${e(copy.message)}</p>${embedVideo(r.videoId,copy.title)}<div class="formgrid">${item('Audience',r.audience)}${item('Category',r.category)}${item('Schedule',format(r.start)+' · '+r.time+' IST')}${item('Repeat',r.repeat)}${item('Language',languages[r.language])}${item('Translations',Object.keys(r.variants||{}).map(k=>languages[k]).join(', '))}</div></section>`+
   button('Back to notifications',route('notifications'),'bell'),modules.notifications[2]);
 }
 if(!staff&&action==='preferences'&&mode==='citizen'){
  return frame(title('Notification preferences')+form('notification-preferences','',select('Your ward','ward',localities,data.notificationProfile.ward)+
   `<fieldset class="wide"><legend>Offices</legend><div class="row">${noticeIssuers.map(i=>check(i,'issuer',data.notificationProfile.issuers.includes(i),i)).join('')}</div></fieldset><fieldset class="wide"><legend>Topics (choose none for all)</legend><div class="row">${noticeCategories.map(i=>check(i,'category',data.notificationProfile.categories.includes(i),i)).join('')}</div></fieldset>`,
   submit('Save preferences')+cancel('notifications')),modules.notifications[2]);
 }
 if(!staff){
  const list=noticeFeed(data,{publicOnly:mode==='public',ward:mode==='public'?f.ward:''});
  const items=list.filter(n=>!f.status||(f.status==='Read')===!!data.readNotices[n.key]);
  const pg=controls('notifications',items);
  const extra=mode==='citizen'?`<div class="row">${button('Notification preferences',route('notifications','preferences'),'edit')}${list.some(n=>!data.readNotices[n.key])?`<button class="btn" data-read-all>${icon('check')} Mark all as read</button>`:''}</div>`:'';
  return frame(title(page,'Service updates from the MLA and councillor offices.',extra)+
   `<section class="card">${mode==='public'?filterInput('notifications','ward','All-ward notices',localities,f.ward):filterInput('notifications','status','All statuses',['Unread','Read'],f.status)}</section>`+
   (items.length?pg.slice.map(n=>{
    const copy=noticeCopy(n,currentLanguage()),read=!!data.readNotices[n.key];
    return `<article class="card stack announcement ${read||mode==='public'?'':'unread'}"><div class="row between"><div class="row">${pill(n.category)}<small>${e(n.issuer)} · ${format(n.event)} · ${e(n.audience)}</small></div>${mode==='citizen'?pill(read?'Read':'Unread'):''}</div><h2 data-no-translation>${e(copy.title)}</h2><p data-no-translation>${e(copy.message)}</p>${embedVideo(n.videoId,copy.title)}${mode==='citizen'&&!read?`<div><button class="btn" data-read-notice="${e(n.key)}">${icon('check')} Mark as read</button></div>`:''}</article>`;
   }).join('')+pg.foot:empty('No office notices match this selection.')),modules.notifications[2]);
 }
 const list=sift('notifications',data.officeNotices.filter(x=>!x.archived));
 const pg=controls('notifications',list,{capture:'Office notification register',columns:['Reference','Notice','Issuer','Audience','Date','Repeat','Status'],serialize:n=>[n.id,n.title,n.issuer,n.audience,n.start,n.repeat,n.status]});
 return frame(title(page,'Create, schedule and review MLA and councillor office notices.',button('New notice',route('notifications','new'),'plus','primary'))+
  `<section class="card">${filterBar('notifications',['Draft','Scheduled','Published'])}${list.length?table(['Notice','Office','Audience','Schedule','Status','Actions'],pg.slice.map(n=>[rowName(n),e(n.issuer),e(n.audience),e(format(n.start)+' · '+n.repeat),pill(n.status),`<div class="actions">${act('View '+n.id,route('notifications','view',n.id),'view')}${act('Edit '+n.id,route('notifications','edit',n.id),'edit')}${permissionsForDelete('notifications')?act('Delete '+n.id,route('notifications','delete',n.id),'trash'):''}</div>`])):'<p>No matching notices.</p>'}${pg.foot}</section>`,modules.notifications[2]);
}
function saveOfficeNotice(kind,id,f,decision){
 if(kind==='notification-preferences'){
  data.notificationProfile={ward:str(f,'ward'),issuers:f.getAll('issuer'),categories:f.getAll('category')};
  return finish('notifications','','','Notification preferences saved.');
 }
 requireValue(['office','command'].includes(mode),'Select an office role.');
 const old=data.officeNotices.find(x=>x.id===id);
 const r={id:id||uid('OFF'),variants:{}};
 for(const k of ['title','issuer','category','audience','start','time','repeat','end','message'])r[k]=str(f,k);
 r.language=Object.entries(languages).find(([,name])=>name===str(f,'language'))?.[0]||'en';
 requireValue(r.title&&r.message&&r.start&&noticeIssuers.includes(r.issuer),'Complete the office, title, message and release date.');
 requireValue(!r.end||r.end>=r.start,'The repeat end date must be on or after the release date.');
 assignVideo(r,f);
 for(const key of Object.keys(languages)){
  const title=str(f,'title_'+key),message=str(f,'message_'+key);
  requireValue(Boolean(title)===Boolean(message),'Enter both translation fields for '+languages[key]+'.');
  if(title)r.variants[key]={title,message};
 }
 const scheduled=new Date(r.start+'T'+r.time+':00+05:30')>new Date();
 r.status=decision==='draft'?'Draft':scheduled?'Scheduled':'Published';
 if(old)data.officeNotices[data.officeNotices.indexOf(old)]=r;else data.officeNotices.unshift(r);
 audit('Office notification '+r.status.toLowerCase(),r.id+' · '+r.issuer);
 return finish('notifications','view',r.id,r.status==='Draft'?'Draft saved.':scheduled?'Notice scheduled.':'Notice published.');
}
function householdPage(action,id){
 const citizen=mode==='citizen',staff=mode==='office';
 const r=householdById(id);
 if(action==='delete'&&r&&permissionsForDelete('households'))return removePage('households',r);
 const own=effectiveFamilyFor(getPerson(demoResident)||{id:demoResident});
 const owned=own?[own]:[];
 const allowed=!citizen||owned.some(h=>h.id===r?.id);
 const requestQueue=data.householdRequests.filter(x=>!citizen||x.residentId===demoResident||x.requester===demoResident);
 if(staff&&(action==='new'||action==='edit'&&r)){
  return frame(title(r?'Edit household':'Add household',r?.id||'')+form('household-save',r?.id||'',
   textField('Household label','title',r?.title,{wide:true,extra:'maxlength="110"'})+
   select('Ward','locality',localities,r?.locality||localities[0])+textField('Service landmark','landmark',r?.landmark,{required:false})+
   select('Verification status','status',['Needs review','Verified','Inactive'],r?.status||'Needs review')+area('Office service note','serviceNote',r?.serviceNote,false),submit('Save changes')+cancel('households')),
   'Record an address label that the office can recognise. A household may include family members and other residents. Membership is verified separately.');
 }
 if(staff&&r&&action==='connect'&&identityEditor())return frame(title('Verify a family connection',r.title)+connectionForm(r),modules.households[2]);
 if(staff&&action==='link'&&r){
  return frame(title('Link household member',r.title)+form('household-link',r.id,
   textField('Fictional resident reference','residentId','',{extra:'placeholder="RES-000005"'})+
   select('Relationship','relation',relationships,relationships[2])+select('Consent source','consentSource',['In-person service desk','Citizen submitted request','Reviewed consent form'],'In-person service desk')+
   area('Verification note','note')+check('The resident or guardian consented to the proposed link.','confirmed'),submit('Submit for review')+button('Cancel',route('households','view',r.id),'view')),
   'Use the fictional resident reference. Relationships are confirmed before approval. A voter card or shared address does not establish a relationship.');
 }
 const ticket=requestQueue.find(x=>x.id===id);
 if(staff&&ticket&&action==='review'){
  return frame(title('Review household link',ticket.id)+`<section class="card formgrid">${item('Household',ticket.household)}${item('Resident',ticket.residentId)}${item('Relationship',ticket.relation)}${ticket.otherResidentId?item('Related citizen',ticket.otherResidentId):''}${item('Consent source',ticket.consentSource)}${item('Submitted note',ticket.note)}</section>`+
   form('household-review',ticket.id,select('Review decision','decision',['Approve link','Reject link'],'Approve link')+area('Review note','reviewNote')+
    check('I verified the consent and relationship details.','confirmed'),submit('Save review')+cancel('households')),
  'Approval creates the household association only if the resident has no verified membership in another active household.');
 }
 if(citizen&&action==='request'){
  return frame(title('Request a household link')+form('household-link','',textField('Household reference','household',owned[0]?.id||'',{extra:'placeholder="H-01-0001"'})+
   textField('Resident reference (self or household member)','residentId',demoResident,{extra:'maxlength="16"'})+
   select('Relationship','relation',relationships,relationships[2])+area('Reason for the link','note')+
   check('I consent to the office verifying this household link.','confirmed'),submit('Submit for review')+cancel('households')),
   'The office reviews your request and checks the relationship before adding it to a household.');
 }
 if(staff&&r?.members.length&&action==='member'){
  return frame(title('Review current household membership',r.title)+form('household-member',r.id,
   select('Resident','residentId',r.members.filter(x=>x.status==='Verified').map(x=>x.residentId))+
   select('Action','memberAction',['Update relationship','End membership'],'Update relationship')+
   select('Relationship','relation',relationships,relationships[2])+area('Review note','note')+check('I confirmed the change with the household.','confirmed'),submit('Save review')+button('Cancel',route('households','view',r.id),'view')),
   'End membership when someone leaves the household or an association was recorded in error. The record stays in the household history.');
 }
 if(r&&action==='view'&&allowed){
  const active=r.members.filter(x=>x.status==='Verified');
  const details=`<div class="formgrid">${item('Ward',r.locality)}${item('Service landmark',r.landmark)}${item('Verified members',String(active.length))}${staff?item('Office service note',r.serviceNote):''}</div>`;
  return frame(title(r.title,r.id,`<div class="row">${staff?button('Edit household',route('households','edit',id),'edit')+button('Link household member',route('households','link',id),'plus','primary'):button('Request a household link',route('households','request'),'plus','primary')}</div>`)+
   `<section class="card stack"><div class="row">${pill(r.status)}</div>${details}</section><section class="card"><div class="surfaceTitle"><h2>Household members</h2>${staff&&active.length?button('Review membership',route('households','member',id),'shield'):''}${staff&&active.length>1&&identityEditor()?button('Verify a family connection',route('households','connect',id),'plus'):''}</div>${r.members.length?table(['Resident reference','Relationship','Status','Linked on'],r.members.filter(x=>staff||x.status==='Verified').map(m=>[e(m.residentId),e(m.relation),pill(m.status),format(m.date)])):'<p>No verified associations are recorded for this household.</p>'}</section>`+
   familyCards(r)+button('Back to households',route('households'),'people'),modules.households[2]);
 }
 const f=filters.households||{};
 let list=(citizen?owned:data.households).filter(x=>!x.archived);
 const q=f.q?.trim()||'';
 if(staff&&/^RES-\d{6}$/i.test(q)){
  const p=getPerson(q.toUpperCase()),h=p&&effectiveFamilyFor(p);
  list=h?[h]:[];
 }else if(staff&&!isPrivate&&/^H-\d{2}-\d{4}$/i.test(q)){
  const h=householdById(q.toUpperCase());list=h?[h]:[];
 }else if(staff&&!isPrivate){
  const overridden=new Set(data.households.map(x=>x.id));
  const summaries=wards.flatMap((w,i)=>Array.from({length:w.households},(_,n)=>{
   const suffix=String(n+1).padStart(4,'0');
   const ref='H-'+String(i+1).padStart(2,'0')+'-'+suffix;
   return {id:ref,title:'Family household '+suffix+' · '+w.name.split(' · ')[1],locality:w.name,status:'Verified',generated:true};
  }));
  list=[...list,...summaries.filter(x=>!overridden.has(x.id))];
 }
 list=sift('households',list);
 if(staff&&/^RES-\d{6}$/i.test(q)){
  const p=getPerson(q.toUpperCase()),h=p&&effectiveFamilyFor(p);
  if(h&&(!f.ward||h.locality===f.ward)&&(!f.status||h.status===f.status))list=[h];
 }
 const membersCount=(h)=>h.generated?4:verifiedMembers(h).length;
 const pg=controls('households',list,{capture:'Household register',columns:['Household','Reference','Ward','Verification','Verified members'],serialize:h=>[h.title,h.id,h.locality,h.status,membersCount(h)]});
 const queue=staff?requestQueue:requestQueue.slice(0,10);
 const queuePage=controls('household-queue',queue);
 const reqTable=`<section class="card"><h2>${staff?'Household link review queue':'My household link requests'}</h2>${queue.length?table(['Reference','Household','Resident','Relationship','Status','Actions'],queuePage.slice.map(x=>[e(x.id),e(x.household),e(x.residentId),e(x.relation),pill(x.status),staff&&x.status==='Needs review'?act('Review '+x.id,route('households','review',x.id),'check'):'—'])):'<p>No household link requests yet.</p>'}${queuePage.foot}</section>`;
 return frame(title(citizen?'My household':'Household mapping',citizen?'Review verified associations and ask the office to make a change.':'Review household associations separate from the source electoral roll.',staff?button('Add household',route('households','new'),'plus','primary'):button('Request a household link',route('households','request'),'plus','primary'))+
  (staff?metricTiles([['Households in population model',number(totalHouseholds)],['Household records opened',data.households.length],['Awaiting link review',requestQueue.filter(x=>x.status==='Needs review').length]]):'')+
  `<section class="card"><div class="surfaceTitle"><h2>Households</h2></div>${staff?filterBar('households',['Needs review','Verified','Inactive']):''}${list.length?table(['Household','Ward','Verified members','Status','Actions'],pg.slice.map(h=>[rowName(h),e(h.locality),membersCount(h),pill(h.status),rowActions('households',h,staff&&!h.generated)])):'<p>No matching household associations.</p>'}${pg.foot}</section>`+reqTable,modules.households[2]);
}
function saveHousehold(kind,id,f){
 const staff=mode==='office';
 const r=householdById(id);
 if(staff&&kind==='household-save'){
  const h={...r,id:id||uid('HH'),members:r?.members||[]};
  for(const k of ['title','locality','landmark','status','serviceNote'])h[k]=str(f,k);
  requireValue(h.title&&localities.includes(h.locality),'Enter a household label and a valid ward.');
  if(r?.members.some(m=>m.status==='Verified'))requireValue(h.status!=='Inactive','End active memberships before marking a household inactive.');
  const current=data.households.findIndex(x=>x.id===h.id);
  if(current>=0)data.households[current]=h;else data.households.unshift(h);
  audit('Household saved',h.id);
  return finish('households','view',h.id,'Household saved.');
 }
 if(kind==='household-link'){
  const house=staff?r:householdById(str(f,'household').toUpperCase());
  const person=currentWorkspace?getPerson(str(f,'residentId').toUpperCase()):getPerson(str(f,'residentId').toUpperCase()||demoResident);
  if(!staff&&person?.id!==demoResident)requireValue(house?.members.some(m=>m.residentId===demoResident&&m.status==='Verified'),'Choose your verified household to request a link for another resident.');
  requireValue(house&&house.status!=='Inactive'&&person,'Enter a valid household and fictional resident reference.');
  requireValue(f.has('confirmed')&&str(f,'note'),'Confirm consent and enter a review note.');
  requireValue(!effectiveFamilyFor(person),'This resident already has a verified household membership. End that membership before requesting a new link.');
  requireValue(!data.householdRequests.some(x=>x.residentId===person.id&&x.status==='Needs review'),'A link request for this resident is already in review.');
  if(!data.households.some(x=>x.id===house.id))data.households.unshift(house);
  const t={id:uid('LINK'),household:house.id,residentId:person.id,relation:str(f,'relation'),consentSource:staff?str(f,'consentSource'):'Citizen submitted request',note:str(f,'note'),date:today(),status:'Needs review',requester:staff?'Office':demoResident};
  data.householdRequests.unshift(t);
  audit('Household link requested',t.id+' · '+house.id);
  return finish('households','','','Household link submitted for review.');
 }
 if(staff&&kind==='household-review'){
  const t=data.householdRequests.find(x=>x.id===id);
  requireValue(t?.status==='Needs review'&&f.has('confirmed')&&str(f,'reviewNote'),'Confirm the review and enter a note.');
  const approves=str(f,'decision')==='Approve link';
  if(approves){
   const h=data.households.find(x=>x.id===t.household);
   requireValue(h&&h.status!=='Inactive','Open an active household before approving.');
   const p=getPerson(t.residentId);
   requireValue(p&&!p.archived,'This resident is unavailable.');
   approveProfileFamily(t,h,p);
  }
  t.status=approves?'Approved':'Rejected';t.reviewNote=str(f,'reviewNote');
  audit('Household link '+t.status.toLowerCase(),t.id+' · '+t.household);
  return finish('households','','','Household link review saved.');
 }
 if(staff&&kind==='household-member'){
  const member=r?.members.find(x=>x.residentId===str(f,'residentId')&&x.status==='Verified');
  requireValue(member&&f.has('confirmed')&&str(f,'note'),'Select a verified member and confirm the change.');
  if(str(f,'memberAction')==='End membership'){member.status='Ended';member.ended=today();}else member.relation=str(f,'relation');
  if(!data.households.some(h=>h.id===id))data.households.unshift(r);
  audit('Household membership updated',r.id+' · '+member.residentId);
  return finish('households','view',r.id,'Membership review saved.');
 }
}
function rollImport(action){
 if(action==='scan'||!rollDraft)return frame(title('Scan electoral roll PDF','OCR uses the local server to load the PDF worker.')+
  '<section class="card stack"><p>Run node serve.mjs from the extracted folder. Open the local address and go to Data feeds → Scan electoral roll PDF.</p>'+button('Synthetic sample PDF','/assets/Synthetic_Electoral_Roll_Sample.pdf','download')+'</section>'+cancel('imports'),modules.imports[2]);
 const d=rollDraft;
 const f=filters['roll-preview']||{};
 const filtered=d.cards.filter(x=>!f.status||(f.status==='Flagged')===(!x.name||!x.epic||!x.age||x.confidence<75||x.duplicate));
 const pg=controls('roll-preview',filtered);
 const mask=(x)=>x?x.slice(0,3)+'••••'+x.slice(-2):'—';
 const show=rollShowFields;
 const unique=d.cards.filter(x=>x.epic&&!x.duplicate).length;
 const flagged=d.cards.filter(x=>!x.name||!x.epic||!x.age||x.confidence<75||x.duplicate).length;
 const display=d.pages.some(x=>x.method==='OCR')?'Scanned OCR':'Text extraction';
 return frame(title('Review electoral roll extraction',display+' · Pages '+d.from+'–'+d.to+' of '+d.total,button('Start another scan',route('imports','scan'),'sync'))+
  metricTiles([['Pages processed',d.pages.length],['Cards recognised',d.cards.length],['Unique references',unique],['Flagged for review',flagged]])+
  `<details class="card"><summary>Page-level results</summary><div class="tablewrap">${table(['Page','Method','Type','Recognised','Flagged'],d.pages.map(x=>[x.page,e(x.method),e(x.kind),x.found,x.flagged]))}</div></details>
  <section class="card roll-review"><div class="surfaceTitle"><h2>Private review grid</h2><div class="row">${filterInput('roll-preview','status','All scanned cards',['Flagged','Recognised'],f.status)}<button class="btn" type="button" data-roll-reveal>${icon('view')} ${show?'Mask extracted fields':'Show local extracted fields'}</button></div></div>${
   filtered.length?table(['Page / card','Section','Elector reference','Elector name','Relation / name','House','Age / gender','Review'],pg.slice.map(x=>[
    x.page+' / '+x.cell,e(x.section||'—'),e(show?x.epic||'—':mask(x.epic)),e(show?x.name||'—':x.name?'Present':'Missing'),
    e(show?(x.relationship||'')+' '+(x.relative||''):'Masked'),e(show?x.house||'—':'Masked'),e(show?(x.age||'—')+' / '+(x.gender||'—'):'Masked'),
    pill(x.duplicate?'Duplicate':!x.name||!x.epic||!x.age||x.confidence<75?'Needs review':'Recognised')+ `<small class="subline">${x.confidence}% confidence</small>`
   ])):'<p>No recognised cards match this selection. Review the source and enter verified totals below.</p>'}${pg.foot}</section>`+
  form('roll-stage','',
   textField('Assembly constituency','constituency',d.meta.constituency||'')+textField('Polling part number','part',d.meta.part||'',{extra:'maxlength="16"'})+
   textField('Roll revision or qualifying date','version',d.meta.revision||'',{extra:'maxlength="55"'})+
   select('Demo geography','locality',['All demo wards',...localities],'All demo wards')+
   textField('Verified electors for this upload','verifiedCount',String(unique),{type:'number',extra:'min="0" max="100000" step="1"'})+
   area('Review note','note','',false)+check('I checked the cover, part reference and verified count.','confirmed'),
   submit('Stage verified summary')+cancel('imports')),
  'Review each page and confirm the correct constituency, part and elector count. Only the summary you approve goes to the batch history. The recognition estimate is not the official elector total.');
}
function stageRoll(f){
 requireValue(rollDraft&&f.has('confirmed'),'Review the scan and confirm the data before staging.');
 const constituency=str(f,'constituency'),part=str(f,'part'),version=str(f,'version'),raw=str(f,'verifiedCount'),locality=str(f,'locality');
 requireValue(constituency&&part&&version&&raw!==''&&Number.isInteger(Number(raw))&&Number(raw)>=0,'Enter a valid constituency, part, release and verified count.');
 const n=Number(raw),draft=rollDraft;
 const r={id:uid('IMP'),title:'Electoral roll · Part '+part,feed:'Electoral roll',method:'Browser PDF extraction',version,
  locality,date:today(),status:'Review',sourceRef:constituency+' / Part '+part,intent:'Verified part summary',
  rows:[{ref:constituency.replace(/[^A-Za-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,48)+'-PART-'+part,value:n+' verified electors; '+draft.pages.length+' pages processed; '+draft.cards.length+' cards recognised'}],
  scanStats:{count:n,pages:draft.pages.length,cards:draft.cards.length},reviewNote:str(f,'note')};
 r.changes=classify(r,r.rows);
 data.batches.unshift(r);
 audit('Electoral PDF summary staged',r.id+' · Part '+part);
 rollDraft=null;rollShowFields=false;
 return finish('imports','view',r.id,'Verified roll summary staged for batch approval.');
}

const currentWs=()=>privateMeta||demoWorkspaces[demoWorkspace];
const isPrivate=Boolean(currentWorkspace);
let privateMeta=null,privateLoading=false,privateError='',privateSnapshot={},privateWrite=Promise.resolve();
let workspaceDirectory=null,workspaceMembers=[];
const archived=(r)=>r.archived===true;
const mobileLogin=()=>['citizen','field'].includes(mode)&&location.pathname.split('/')[2]==='login';

function mobileSignIn(){
 const r=roles[mode],next=new URLSearchParams(location.search).get('next')||'';
 return `<main class="mobileEntry"><header class="mobile-entry-top row between">${brand()}${languageControl()}</header><section class="mobile-scene"><div><div class="overline">${e(app.name)}</div><h1>${mode==='field'?'Start your field day':'Your constituency on mobile'}</h1><p>${mode==='field'?'Check your assignments, visits and evidence.':'Requests, household services and updates in one place.'}</p></div></section>
 <section class="authForm"><h2>Sign in</h2><p>${e(r.title)} · Demonstration access</p><form data-form="demo-login"><input type="hidden" name="role" value="${mode}"><input type="hidden" name="next" value="${e(next)}">
 ${workspaceSelect()}${textField('Demo username','username','',{extra:'autocomplete="username"'})}
 <div class="passwordField">${textField('Demo password','password','',{type:'password',extra:'autocomplete="current-password"'})}<button type="button" class="btn" data-show-password aria-pressed="false">Show password</button></div>${check('Remember this role on this device','remember')}
 <div class="error" data-error hidden role="alert"></div><div class="row formActions">${submit('Open '+(mode==='field'?'Field App':'Citizen App'),'shield')}<button class="btn" type="button" data-quick-login>${icon('spark')} Use sample sign-in</button></div></form>
 ${signInHelp('Choose a sample constituency and use sample sign-in, or enter demo and JanConnect360. Your previous screen opens after sign-in.')}</section></main>`;
}
function workspaceSelect(){
 return `<label>Constituency workspace<select name="workspace">${Object.entries(demoWorkspaces).map(([id,w])=>`<option value="${id}" ${demoWorkspace===id?'selected':''}>${e(w.name)} · Demo</option>`).join('')}</select></label>`;
}
function sectionMenu(active){
 const groups=[['Workspace',['home','reports','roadmap']],['Citizen services',['cases','assistance','schemes','blood','appointments']],['Jobs and livelihoods',['jobs','work-profile']],['Communications',['notifications','outreach','delivery']],['Constituency registers',['geography','population','people','households','directory','imports']],['Office & field',['projects','work-updates','programmes','tasks','visits','documents','organisation','assistant']],['Administration',['staff','masters','tenants','mla','access','audit','faq']]];
 return groups.map(([name,keys])=>{
  const links=keys.filter(k=>roleMenus().includes(k));
  return links.length?`<div class="section-caption">${e(name)}</div>${links.map(k=>nav(k,active)).join('')}`:'';
 }).join('');
}
function areaPage(action,id){
 const tab=['wards','booths','hierarchy'].includes(action)?action:id?.startsWith('PART-')?'booths':id?.startsWith('W-')?'wards':'hierarchy';
 const scope=currentWs();
 const rows=tab==='booths'?pollingParts.map(x=>({id:x.id,title:x.title,locality:x.ward,type:'Polling part',status:'Mapped',electors:x.electors,revision:x.revision})):
 tab==='wards'?wards.map((w,i)=>({id:w.id,title:w.name,locality:w.name,type:'Local body ward',status:'Mapped',population:w.population,households:w.households,zone:w.zone,parts:w.parts})):
 [{id:'IND',title:'India',type:'Country'}, {id:'GA',title:'Goa',type:'State'},{id:'DIST',title:scope.district||'Workspace district',type:'District'},
 {id:scope.code||'AC',title:scope.assembly,type:'Assembly constituency'},{id:'LB',title:scope.localBody||'Workspace local body',type:'Local body'},
 ...wards.map(w=>({id:w.id,title:w.name,locality:w.name,type:'Local body ward',population:w.population,households:w.households,parts:w.parts}))].map(x=>({...x,status:'Mapped'}));
 const merged=rows.map(x=>({...x,...data.areaRecords.find(a=>a.id===x.id)})).filter(r=>!archived(r));
 const active=merged.find(x=>x.id===id);
 const write=mode==='office'&&['supervisor','steward'].includes(loginRole);
 if(action==='edit'&&active&&write)return frame(title('Edit geography mapping',active.id)+form('area-save',id,
  textField('Display label','title',active.title)+textField('Source reference','reference',active.reference,{required:false})+select('Mapping status','status',['Mapped','Needs review','Inactive'],active.status)+
  textField('Locality or section','section',active.section,{required:false})+area('Verification note','description',active.description,false),submit('Save changes')+cancel('geography')),modules.geography[2]);
 if(active&&action==='view')return frame(title(active.title,active.id,write?button('Edit mapping',route('geography','edit',id),'edit'):'')+`<section class="card stack"><div>${pill(active.status)}</div><div class="formgrid">${item('Level',active.type)}${item('Ward',active.locality)}${item('Zone',active.zone)}${item('Source reference',active.reference||active.revision)}${item('Polling parts',String(active.parts??'—'))}${item('Sample electorate',String(active.electors??'—'))}</div><p>${e(active.description||'Demo geography cross-reference. Electoral polling parts and administrative wards use separate source references.')}</p></section>`+button('Back to geography',route('geography'),'map'),modules.geography[2]);
 const list=sift('geography',merged);
 const pg=controls('geography',list,{capture:'Geography and polling-part register',columns:['Reference','Name','Level','Ward','Status'],serialize:x=>[x.id,x.title,x.type,x.locality,x.status]});
 const tabs=`<div class="viewSwitch row">${[['hierarchy','Hierarchy'],['wards','Wards'],['booths','Polling parts and booths']].map(([key,n])=>`<a href="${route('geography',key)}" ${key===tab?'aria-current="page"':''}>${n}</a>`).join('')}</div>`;
 return frame(title('Constituency geography',scope.assembly)+tabs+`<section class="card">${filterBar('geography',['Mapped','Needs review','Inactive'])}${table(['Reference / name','Level','Ward','Status','Actions'],pg.slice.map(x=>[rowName(x),e(x.type),e(x.locality||'—'),pill(x.status),act('View '+x.id,route('geography','view',x.id),'view')+(write?act('Edit '+x.id,route('geography','edit',x.id),'edit'):'')]))}${pg.foot}</section>`,modules.geography[2]);
}
function getPerson(id){
 const existing=data.peopleRecords.find(r=>r.id===id), model=!isPrivate&&personRef(id);
 if(existing)return existing;
 return model?demoCitizen(model):null;
}
function peoplePage(action,id){
 const record=getPerson(id);
 const write=mode==='office'&&['supervisor','steward'].includes(loginRole);
 if(action==='delete'&&record&&!archived(record)&&write)return removePage('people',record);
 if(write&&(action==='new'||action==='edit'&&record&&!archived(record))){
  return frame(title(record?'Edit citizen profile':'Add citizen',record?.id||'')+
   form('people-save',id||'',profileFieldsUI(record),submit('Save citizen')+cancel('people')),
   'Name, ward and service ownership establish the profile. Add identity, photo or contact details only where needed. Household links have their own verification workflow.');
 }
 if(record&&!archived(record)&&action==='view'){
  return frame(title(record.title,record.id,`<div class="row">${write?button('Edit citizen',route('people','edit',id),'edit'):''}${mode==='office'&&roleMenus().includes('assistance')?button('Start scheme assistance',route('assistance','new',id),'plus','primary'):''}</div>`)+profileSummary(record),modules.people[2]);
 }
 const f=filters.people||{};
 const q=(f.q||'').trim();
 const allChanges=data.peopleRecords;
 const model=!isPrivate ? residents(f.ward, /^(RES|H-)/i.test(q)?q:'') : [];
 const materialise=Boolean(f.status||f.booth||f.language||f.owner||f.reference||f.from||f.to||f.sort||q&&!/^(RES|H-)/i.test(q));
 const suppressed=new Set(allChanges.map(x=>x.id));
 const additions=sift('people',allChanges.filter(x=>!archived(x)));
 const ids=model.filter(n=>!suppressed.has('RES-'+String(n).padStart(6,'0')));
 const modelRows=materialise?sift('people',ids.map(n=>demoCitizen(resident(n)))):ids;
 const list=[...additions,...modelRows];
 const pg=controls('people',list);
 const selected=pg.slice.map(x=>typeof x==='number'?demoCitizen(resident(x)):x);
 exportSets.set('people',{name:'Citizen register page',columns:['Reference','Ward','Polling part','Status'],rows:selected.map(x=>[x.id,x.locality,x.booth,x.status])});
 return frame(title('Citizen service register',isPrivate?'Private constituency records':'Search 150,000 fictional resident references.',write?button('Add citizen',route('people','new'),'plus','primary'):'')+
  `<section class="card">${filterBar('people',['Active','Needs review','Inactive'])}${list.length?table(['Citizen','Ward','Polling part','Language','Status','Actions'],selected.map(x=>[rowName(x),e(x.locality),e(x.booth||'—'),e(x.language),pill(x.status),rowActions('people',x,write)])):'<p>No matching citizen records.</p>'}${pg.foot}<p class="minor">Export covers the displayed citizen-reference page.</p></section>`,modules.people[2]);
}
function assistancePage(action,id){
 const r=data.assistance.find(x=>x.id===id&&!archived(x));
 const write=mode==='office'&&['supervisor','case'].includes(loginRole);
 if(action==='delete'&&write&&r)return removePage('assistance',r);
 if(write&&(action==='new'||action==='edit'&&r)){
  const pre=action==='new'?getPerson(id):getPerson(r.residentId);
  const scheme=r?.scheme||Object.keys(schemeTypes)[0];
  return frame(title(r?'Update scheme assistance':'Screen citizen for scheme assistance',r?.id||'')+
   `<section class="card"><h2>Eligibility screening</h2><p>Use this checklist to record an initial recommendation. The department confirms eligibility. The scheme selector shows the current demonstration criteria below.</p><div data-scheme-guidance></div></section>`+
   form('assistance-save',r?.id||'',
    textField('Citizen reference','residentId',r?.residentId||pre?.id,{extra:'placeholder="RES-000001"'})+
    select('Scheme','scheme',Object.keys(schemeTypes),scheme)+select('Status','status',stages,r?.status||'Eligibility review')+
    select('Intake channel','channel',['Office desk','Field referral','Citizen request'],r?.channel||'Office desk')+
    ownerSelect('Case owner','owner',r?.owner||(!currentWorkspace?'Scheme navigator':''))+select('Priority','priority',['Normal','High','Urgent'],r?.priority||'Normal')+
    textField('Department application reference','reference',r?.reference,{required:false})+
    textField('Follow-up deadline','due',r?.due,{required:false,type:'date'})+
    textField('Benefit received on','benefitOn',r?.benefitOn,{required:false,type:'date'})+
    textField('Benefit amount (INR, if applicable)','amount',r?.amount,{required:false,type:'number',extra:'min="0" step="1"'})+
    check('Citizen consent recorded','consent',r?.consent)+check('Eligibility and documents checked','verified',r?.verified)+
    area('Screening, documents and follow-up notes','description',r?.description),submit('Save assistance record')+cancel('assistance')),
   'Record consent, department reference and the date of any benefit. The assistance report counts distinct citizens separately from application and benefit transactions.');
 }
 if(r&&action==='view'){
  const p=getPerson(r.residentId);
  const doc=docAction('aid-detail','Assistance case PDF',reportDoc(r.title,[['Reference',r.id],['Citizen reference',r.residentId],['Scheme',r.scheme],['Status',r.status],['Ward',r.locality],['Follow-up',r.due],['Application reference',r.reference],['Benefit date',r.benefitOn]]));
  return frame(title(r.scheme,r.id,`<div class="row">${write?button('Update assistance',route('assistance','edit',id),'edit','primary'):''}${doc}</div>`)+
   `<section class="card stack"><div>${pill(r.status)}</div><div class="formgrid">${item('Citizen',r.residentId)}${item('Ward',r.locality)}${item('Owner',r.owner)}${item('Application reference',r.reference)}${item('Follow-up',format(r.due))}${item('Benefit received',format(r.benefitOn))}</div><p>${e(r.description)}</p>${p&&roleMenus().includes('people')?button('View citizen',route('people','view',p.id),'people'):''}</section><section class="card"><h2>Assistance timeline</h2>${timeline(r.timeline)}</section>`,modules.assistance[2]);
 }
 const list=sift('assistance',data.assistance.filter(r=>!archived(r)));
 const pg=controls('assistance',list,{capture:'Scheme assistance register',columns:['Reference','Citizen reference','Scheme','Ward','Owner','Status','Department reference','Benefit date'],serialize:x=>[x.id,x.residentId,x.scheme,x.locality,x.owner,x.status,x.reference,x.benefitOn]});
 return frame(title('Scheme assistance','Screen, refer, submit and track the benefit through receipt.',write?button('Start screening',route('assistance','new'),'plus','primary'):'')+
  metricTiles([['Active assistance cases',list.filter(x=>!['Ineligible','Closed','Benefit received'].includes(x.status)).length],['Submitted or later',list.filter(x=>['Submitted','Sanctioned','Benefit received'].includes(x.status)).length],['Distinct beneficiaries',new Set(list.filter(x=>x.status==='Benefit received').map(x=>x.residentId)).size]])+
  `<section class="card">${filterBar('assistance',stages)}${list.length?table(['Assistance case','Ward','Owner','Status','Actions'],pg.slice.map(x=>[rowName(x),e(x.locality),e(x.owner),pill(x.status),rowActions('assistance',x,write)])):'<p>No matching assistance cases.</p>'}${pg.foot}</section>`,modules.assistance[2]);
}
function updateSchemeGuidance(){
 const el=appEl.querySelector('[data-scheme-guidance]');
 if(!el)return;
 const values=new FormData(appEl.querySelector('form[data-form="assistance-save"]'));
 const p=getPerson(str(values,'residentId').toUpperCase()),rule=schemeTypes[str(values,'scheme')];
 if(!rule){el.innerHTML='';return;}
 const band=rule.band.length?'Demo age bands: '+rule.band.join(', ')+'.':'Age alone does not determine this referral.';
 el.innerHTML=`<p><b>${e(band)}</b> ${p?e(p.age+' · '+(!rule.band.length||rule.band.includes(p.age)?'Meets demo age screening':'Check an alternative or verify with the department')):''}</p><p>Suggested documents · ${e(rule.docs)}</p>`;
}
function organisationPage(action,id){
 const r=data.organisation.find(x=>x.id===id&&!archived(x));
 const write=['supervisor','party','platform'].includes(loginRole);
 if(action==='delete'&&write&&r)return removePage('organisation',r);
 if(write&&(action==='new'||action==='edit'&&r))return frame(title(r?'Edit team unit':'Add team unit')+form('team-save',r?.id||'',
  textField('Unit or desk name','title',r?.title,{wide:true})+select('Unit type','type',teamTypes,r?.type||teamTypes[0])+select('Organisation level','level',levels,r?.level||levels[2])+
  select('Administrative ward','locality',localities,r?.locality||localities[0])+select('Responsible role','owner',teamRoles,r?.owner||teamRoles[0])+
  select('Status','status',['Active','Inactive','Needs review'],r?.status||'Active')+textField('Staffing or approval reference','reference',r?.reference,{required:false})+
  area('Responsibilities and handoff notes','description',r?.description),submit('Save team unit')+cancel('organisation')),modules.organisation[2]);
 if(r&&action==='view')return frame(title(r.title,r.id,write?button('Edit team unit',route('organisation','edit',id),'edit','primary'):'')+
  `<section class="card stack"><div>${pill(r.status)}</div><div class="formgrid">${item('Unit type',r.type)}${item('Level',r.level)}${item('Ward',r.locality)}${item('Responsible role',r.owner)}${item('Approval reference',r.reference)}</div><p>${e(r.description)}</p></section>`,modules.organisation[2]);
 const all=data.organisation.filter(x=>!archived(x)&&(loginRole!=='party'||x.type==='Party administrative desk'));
 const list=sift('organisation',all);
 const pg=controls('organisation',list,{capture:'Office and party administration register',columns:['Reference','Unit','Level','Ward','Role','Status'],serialize:x=>[x.id,x.title,x.level,x.locality,x.owner,x.status]});
 return frame(title('Office, candidate and party administration','Manage team units, volunteer assignments and approval references.',write?button('Add team unit',route('organisation','new'),'plus','primary'):'')+
  `<section class="card">${filterBar('organisation',['Active','Inactive','Needs review'])}${list.length?table(['Unit','Unit type','Level','Responsible role','Status','Actions'],pg.slice.map(x=>[rowName(x),e(x.type),e(x.level),e(x.owner),pill(x.status),rowActions('organisation',x,write)])):'<p>No units match these filters.</p>'}${pg.foot}</section>`,modules.organisation[2]);
}
const modulesDeletable={cases:'cases',projects:'projects',programmes:'programmes',schemes:'schemes',directory:'directory',appointments:'appointments',tasks:'tasks',visits:'visits',documents:'documents',people:'peopleRecords',assistance:'assistance',organisation:'organisation',households:'households',notifications:'officeNotices',outreach:'campaigns'};
function permissionsForDelete(m){
 const owner=loginRole==='supervisor';
 return owner&&Object.hasOwn(modulesDeletable,m)||loginRole==='party'&&m==='organisation'||loginRole==='steward'&&m==='people';
}
function rowActions(m,r,write){
 return `<div class="actions">${act('View '+r.id,route(m,'view',r.id),'view')}${write?act('Edit '+r.id,route(m,'edit',r.id),'edit'):''}${write&&permissionsForDelete(m)?act('Delete '+r.id,route(m,'delete',r.id),'trash'):''}</div>`;
}
function removePage(m,r){
 if(!permissionsForDelete(m))return frame(title('Record unavailable')+button('Return to list',route(m),'list'),modules[m][2]);
 return frame(title('Delete record',r.title||r.id)+form('archive-record',r.id,
  `<p class="wide">This removes the record from active lists and preserves its audit history.</p>${area('Reason for removal','reason')}${check('Confirm removal from active records','confirmed')}`,
  `<button class="btn danger-btn" type="submit">${icon('trash')} Delete record</button>${cancel(m)}`).replace('data-form="archive-record"','data-form="archive-record" data-record-module="'+m+'"'),modules[m][2]);
}
function removeRecord(m,id,f){
 requireValue(permissionsForDelete(m)&&f.has('confirmed')&&str(f,'reason'),'Authorised roles must confirm the removal and enter a reason.');
 const key=modulesDeletable[m];
 let r=data[key].find(x=>x.id===id);
 if(!r&&m==='people'){r=getPerson(id);if(r)data.peopleRecords.push(r);}
 requireValue(r&&!archived(r),'The record is unavailable.');
 if(m==='households')requireValue(!r.members.some(x=>x.status==='Verified'),'End verified memberships before removing the household.');
 if(m==='people')requireValue(!effectiveFamilyFor(r),'End the verified household link first.');
 r.archived=true;r.archivedOn=today();r.archiveReason=str(f,'reason');
 audit('Record deleted from active lists',id+' · '+str(f,'reason'));
 return finish(m,'','','Record removed from active listings.');
}
function saveOps(kind,id,f){
 if(kind==='area-save'){
  requireValue(['supervisor','steward'].includes(loginRole),'Select an authorised office role.');
  const r={id,...fields(f,['title','reference','status','section','description'])};
  requireValue(r.title,'Enter a display label.');
  const i=data.areaRecords.findIndex(x=>x.id===id);
  if(i>=0)data.areaRecords[i]=r;else data.areaRecords.push(r);
  audit('Geography mapping updated',id);
  return finish('geography','','','Mapping saved.');
 }
 if(kind==='assistance-save'){
  requireValue(['supervisor','case'].includes(loginRole),'This role cannot modify scheme assistance.');
  const old=data.assistance.find(x=>x.id===id),p=getPerson(str(f,'residentId').toUpperCase());
  requireValue(p&&!archived(p),'Enter a citizen reference from this workspace.');
  const next={...old,id:id||uid('AID'),date:old?.date||today(),residentId:p.id,locality:p.locality,booth:p.booth,...fields(f,['scheme','status','channel','owner','priority','reference','due','benefitOn','amount','description']),consent:f.has('consent'),verified:f.has('verified')};
  next.title=next.scheme+' · '+p.id;
  requireValue(ownerIsValid(next.owner,old?.owner)&&next.description&&schemeTypes[next.scheme]&&stages.includes(next.status),'Complete the scheme, owner, status and notes.');
  requireValue(!data.assistance.some(x=>x.id!==id&&!archived(x)&&x.residentId===p.id&&x.scheme===next.scheme&&!['Closed','Ineligible'].includes(x.status)),'An active assistance case already exists for this resident and scheme.');
  if(['Ready to submit','Submitted','Sanctioned','Benefit received'].includes(next.status))requireValue(next.consent&&next.verified,'Record consent and document verification before advancing the application.');
  if(['Submitted','Sanctioned','Benefit received'].includes(next.status))requireValue(next.reference,'Enter the department application reference.');
  if(next.status==='Benefit received')requireValue(next.benefitOn&&next.benefitOn<=today(),'Enter a benefit receipt date through today.');
  next.timeline=[...(old?.timeline||[]),{text:next.status+': '+next.description,visibility:'Internal',date:now()}];
  if(old)data.assistance[data.assistance.indexOf(old)]=next;else data.assistance.unshift(next);
  audit('Scheme assistance updated',next.id+' · '+next.status);
  return finish('assistance','view',next.id,'Assistance record saved.');
 }
 requireValue(['supervisor','party','platform'].includes(loginRole),'This role cannot modify team administration.');
 const old=data.organisation.find(x=>x.id===id);
 const next={...old,id:id||uid('TEAM'),date:old?.date||today(),...fields(f,['title','type','level','locality','owner','status','reference','description'])};
 requireValue(next.title&&next.description,'Enter the unit name and responsibilities.');
 if(loginRole==='party')next.type='Party administrative desk';
 if(old)data.organisation[data.organisation.indexOf(old)]=next;else data.organisation.unshift(next);
 if(loginRole!=='party')audit('Team unit saved',next.id);
 return finish('organisation','view',next.id,'Team unit saved.');
}
const fields=(f,names)=>Object.fromEntries(names.map(k=>[k,str(f,k)]));
function deliveryPage(action,id){
 const r=data.deliveryTests.find(x=>x.id===id);
 const write=mode==='office'&&loginRole==='supervisor';
 const channelsForTest=['WhatsApp','SMS','Email','In-app'];
 if(action==='new'&&write)return frame(title('Simulate a notification','Review the message and a fictional delivery result.')+form('simulate-delivery','',
  select('Channel','channel',channelsForTest,'WhatsApp')+select('Test recipient','recipient',['Demo resident A','Demo resident B','Demo staff user'],'Demo resident A')+
  select('Scenario','status',['Delivered','Failed – provider unavailable','Suppressed – recipient opted out','Queued'],'Delivered')+
  textField('Related request or application reference','reference','',{required:false})+
  area('Message','message','Your service request has an update. Open InfiJanConnect360 to view its current status.'),submit('Run simulation','send')+cancel('delivery')),modules.delivery[2]);
 if(r&&action==='view'){
  return frame(title(r.channel+' notification preview',r.id)+`<div class="split"><section class="phonePreview ${r.channel==='WhatsApp'?'whatsapp':''}"><div class="overline">${e(r.channel)} · Sample conversation</div><h2>Constituency service desk</h2><div class="entry">${e(r.message)}</div><small>${e(r.recipient)} · ${e(r.status)}</small></section><section class="card stack"><h2>Simulation result</h2>${pill(r.status)}${item('Recorded on',format(r.date))}${item('Related reference',r.reference)}<p>This preview stays within the workspace.</p></section></div>`+button('Back to delivery tests',route('delivery'),'send'),modules.delivery[2]);
 }
 const list=sift('delivery',data.deliveryTests);
 const pg=controls('delivery',list,{capture:'Notification simulations',columns:['Reference','Channel','Demo recipient','Result','Date'],serialize:x=>[x.id,x.channel,x.recipient,x.status,x.date]});
 return frame(title('Notification simulator','Preview WhatsApp, SMS, email and in-app delivery.',write?button('New simulation',route('delivery','new'),'plus','primary'):'')+
  `<div class="tiles">${channelsForTest.map(c=>`<div class="card"><h3>${c}</h3><p>Simulated delivery, opt-out and failure states.</p></div>`).join('')}</div><section class="card">${filterBar('delivery',['Delivered','Failed – provider unavailable','Suppressed – recipient opted out','Queued'])}${list.length?table(['Test','Channel','Result','Date','Actions'],pg.slice.map(n=>[rowName(n),e(n.channel),pill(n.status),format(n.date),act('View '+n.id,route('delivery','view',n.id),'view')])):'<p>Start a simulation to preview a service notification.</p>'}${pg.foot}</section>`,modules.delivery[2]);
}
function saveDelivery(f){
 requireValue(loginRole==='supervisor'&&str(f,'message'),'Choose a valid demo role and enter a message.');
 const r={id:uid('DLY'),date:today(),...fields(f,['channel','recipient','status','reference','message'])};
 r.title=r.channel+' · '+r.recipient;
 data.deliveryTests.unshift(r);audit('Notification simulation',r.id+' · '+r.status);
 return finish('delivery','view',r.id,'Simulation complete.');
}
function impactPage(){
 const f=filters.impact||{};
 const include=(r)=>(!f.ward||r.locality===f.ward)&&(!f.from||(r.date||r.log?.[0]?.date||'').slice(0,10)>=f.from)&&(!f.to||(r.date||r.log?.[0]?.date||'').slice(0,10)<=f.to);
 const scoped={cases:data.cases.filter(x=>!archived(x)&&include(x)),assistance:data.assistance.filter(x=>!archived(x)&&include(x))};
 const m=serviceMetrics(scoped);
 const measures=[['Distinct citizens helped',m.residents],['Distinct beneficiaries',m.beneficiaries],['Benefits recorded',m.benefits],['Applications submitted or later',m.applications],['Requests received',m.caseCount],['Requests resolved',m.resolved],['Requests open',m.open],['Resolved on time (dated cases)',m.withinTarget],['Median resolution days',m.median]];
 exportSets.set('impact',{name:'Constituency service impact',subtitle:currentWs().name,columns:['Measure','Value'],rows:measures});
 const dt=(k,n)=>`<label>${n}<input type="date" data-filter="impact" data-field="${k}" value="${e(f[k]||'')}"></label>`;
 return frame(title('Service impact and turnaround',currentWs().name,exportButtons('impact'))+
  `<section class="card"><div class="report-controls">${filterInput('impact','ward','All wards',localities,f.ward)}${dt('from','From date')}${dt('to','Through date')}<button type="button" class="btn" data-reset="impact">${icon('sync')} Reset filters</button></div></section>`+
  metricTiles(measures)+`<section class="card"><h2>How results are counted</h2><p>Citizens helped are distinct linked references on resolved queries or assisted welfare cases. Benefits are counted when receipt is confirmed. Median turnaround uses recorded intake and resolution dates. This separates activity from confirmed outcomes.</p></section>`,
  'Filter this workspace by ward and intake date. Use the PDF or CSV for an office briefing.');
}
function blankData(){
 const model=openDemo();
 const empty=Object.fromEntries(Object.entries(model).map(([key,v])=>[key,Array.isArray(v)?[]:key==='connections'?{}:v]));
 empty.households=[];empty.householdRequests=[];empty.officeNotices=[];empty.readNotices={};empty.notificationProfile={ward:localities[0],issuers:[],categories:[]};
 return layerCommunity(layerOps(layerCivic(empty),{privateSpace:true}),{privateSpace:true});
}
function workspaceLink(r){
 const view=r.role==='representative'?'command':'office';
 return '/'+view+'/?workspace='+encodeURIComponent(r.id)+(r.role==='party'?'#/organisation':'');
}
async function loadWorkspaceDirectory(){
 try{workspaceDirectory=await workspaceApi();privateError='';}
 catch(err){workspaceDirectory={status:err.status||0,workspaces:[]};privateError=err.message;}
 render(false);
}
function workspacePage(){
 const warning=privateError?`<p class="minor">${e(privateError)}</p>`:'';
 const listing=workspaceDirectory?.workspaces||[];
 const guest=workspaceDirectory?.status===401;
 return `<main class="hub"><header class="mast">${brand()}<div class="row">${languageControl()}${button('Demo hub','/','grid')}</div></header>
 <div class="stack">${title('Private SaaS workspaces','Create an isolated constituency office or open a workspace you were granted.')}
 ${guest?`<section class="card stack"><div>${button('Sign in with ChatGPT',signInPath,'shield','primary')}</div><p>Workspace membership is checked on every data request.</p></section>`:workspaceDirectory?.status?warning:!workspaceDirectory?'<p>Loading workspaces…</p>':
  `<section class="card"><h2>Your workspaces</h2>${listing.length?table(['Workspace','Constituency','Role','Action'],listing.map(x=>[e(x.name),e(x.assembly),e(x.role),button('Open workspace',workspaceLink(x),'office')])):'<p>You have no workspaces yet.</p>'}</section>${form('create-workspace','',textField('Workspace name','name')+textField('Assembly constituency','assembly'),submit('Create private workspace','plus'))}`}
 ${info('The private workspaces use separate storage. Existing demo projects and records stay in the fictional sample workspaces.')}</div></main>`;
}
async function loadPrivate(){
 privateLoading=true;
 try{
  const r=await workspaceApi('/'+encodeURIComponent(currentWorkspace));
  privateMeta=r.workspace;
  privateSnapshot={...blankData(),...r.data};
  data=structuredClone(privateSnapshot);
  await loadAssignees();
  loginRole=roleMap[r.workspace.role];
  const target=r.workspace.role==='representative'?'command':'office';
  if(mode!==target){location.replace('/'+target+'/?workspace='+encodeURIComponent(currentWorkspace));return;}
 }catch(err){privateError=err.message;}
 render(false);
}
function persistPrivate(){
 if(!privateMeta)return;
 const next=structuredClone(data);
 const changes=Object.fromEntries(Object.entries(next).filter(([key,v])=>JSON.stringify(v)!==JSON.stringify(privateSnapshot[key])));
 if(!Object.keys(changes).length)return;
 privateSnapshot=next;
 privateWrite=privateWrite.then(async()=>{
  if(privateError)return;
  try{
   const reply=await workspaceApi('/'+encodeURIComponent(currentWorkspace),'PUT',{collections:changes,revision:privateMeta.revision});
   privateMeta.revision=reply.revision;
  }catch(err){privateError=err.message;toast='';render(false);}
 });
}
function workspaceAccess(){
 if(privateMeta?.role!=='owner')return frame(title('Workspace membership')+empty('Workspace owners manage membership.'),'Contact the office workspace owner for a role grant.');
 return frame(title('Workspace membership',privateMeta.name)+form('workspace-grant','',
  textField('Teammate ChatGPT email','email','',{type:'email'})+select('Workspace role','role',['representative','officer','steward','party'],'officer'),
  submit('Add or update access','shield'))+
  `<section class="card"><h2>Team access</h2>${table(['Email','Role','Activation','Action'],workspaceMembers.map(r=>[e(r.email),e(r.role),r.active?'Active':'First sign-in pending',r.role==='owner'?'—':`<button type="button" class="iconbtn danger-btn" data-revoke="${e(r.email)}" aria-label="Revoke ${e(r.email)}">${icon('trash')}</button>`]))}</section>`,
  'Grant access to the exact email used by the teammate. They will see only the offices they are a member of in Private SaaS workspaces.');
}
async function updateMembers(){
 const r=await workspaceApi('/'+encodeURIComponent(currentWorkspace)+'/members');
 workspaceMembers=r.members;render(false);
}

const safePortrait=(src)=>/^data:image\/jpeg;base64,[A-Za-z0-9+/=]{20,76000}$/.test(src||'');
const identityEditor=()=>['supervisor','steward'].includes(loginRole);
const portrait=(r)=>safePortrait(r?.photo)?`<img class="profileAvatar" alt="Citizen profile portrait" src="${e(r.photo)}">`:`<div class="profileAvatar" role="img" aria-label="No profile portrait">${icon('people')}</div>`;
const profileBox=(label,body,open=true)=>`<details class="wide card profileSection" ${open?'open':''}><summary><strong>${e(label)}</strong></summary><div class="formgrid" style="padding-top:10px">${body}</div></details>`;
function profileFieldsUI(r){
 const opt={required:false};
 const infoBasics=textField('Citizen display name','title',r?.title,{wide:true,extra:'maxlength="110"'})+
  select('Ward','locality',localities,r?.locality||localities[0])+select('Polling part (optional)','booth',['Unassigned',...pollingParts.map(p=>p.id)],r?.booth||'Unassigned')+
  select('Preferred language','language',['English','Konkani','Marathi','Hindi','Kannada','Tulu'],r?.language||'English')+select('Record status','status',['Active','Needs review','Inactive'],r?.status||'Needs review')+ownerSelect('Office owner','owner',r?.owner||(!currentWorkspace?'Ward service desk':''));
 const demographics=select('Gender (optional)','gender',['Not recorded',...genders],r?.gender||'Not recorded')+
  textField('Self-described gender (optional)','genderNote',r?.genderNote,{...opt,extra:'maxlength="60"'})+
  textField('Date of birth (optional)','dob',r?.dob,{...opt,type:'date',extra:'max="'+today()+'"'})+
  select('Age band if date of birth is unavailable','age',['Not provided','0–17','18–29','30–44','45–59','60+'],r?.age||'Not provided')+
  `<small class="wide" data-age-preview aria-live="polite"></small>`+
  textField('Anniversary date (optional)','anniversary',r?.anniversary,{...opt,type:'date',extra:'max="'+today()+'"'})+
  select('Blood group (self-reported)','bloodGroup',bloodGroups,r?.bloodGroup||'Not recorded')+
  area('Accessibility or service assistance (optional)','accessibility',r?.accessibility,false);
 const address=area('Residential address (optional)','address',r?.address,false)+textField('PIN code','pin',r?.pin,{...opt,extra:'inputmode="numeric" pattern="[0-9]{6}" maxlength="6"'})+
  textField('Mobile number (optional)','mobile',r?.mobile,{...opt,type:'tel',extra:'maxlength="18"'} )+textField('Email (optional)','email',r?.email,{...opt,type:'email',extra:'maxlength="150"'})+
  select('Service contact consent','contact',['Consent required','Consent recorded','Opted out'],r?.contact||'Consent required')+
  textField('Emergency contact name (optional)','emergencyName',r?.emergencyName,{...opt,extra:'maxlength="110"'})+
  textField('Emergency contact phone (optional)','emergencyPhone',r?.emergencyPhone,{...opt,type:'tel',extra:'maxlength="18"'});
 const ids=`<p class="wide minor">Use only identifiers needed for this service. Aadhaar records contain the final four digits and a verification status.</p>`+
  textField('Voter ID / EPIC (optional)','epic',r?.epic,{...opt,extra:'maxlength="24" autocomplete="off"'})+
  textField('Aadhaar final four digits (optional)','aadhaarLast4',r?.aadhaarLast4,{...opt,extra:'inputmode="numeric" maxlength="4" pattern="[0-9]{4}" autocomplete="off"'})+
  select('Identity verification status','identityStatus',idStatus,r?.identityStatus||'Not checked')+
  `<div class="profileSummary wide">${portrait(r)}<div class="stack"><label>Profile photo (optional)<input type="file" name="portrait" accept="image/jpeg,image/png,image/webp"></label><small>JPG, PNG or WebP up to 5 MB. The app stores only a resized portrait.</small>${r?.photo?check('Remove current portrait','removePortrait'):''}</div></div>`;
 return profileBox('Citizen and locality',infoBasics)+profileBox('Personal information',demographics)+profileBox('Address and contact details',address,false)+profileBox('Identity and photo',ids,false)+area('Office service note','description',r?.description,false)+citizenFamilyEditor(r);
}
function profileSummary(r){
 const age=completedAge(r.dob,today()),members=effectiveFamilyFor(r);
 const canIdentity=identityEditor();
 const relatedCases=data.cases.filter(x=>x.residentId===r.id&&!x.archived).length;
 const relatedAid=data.assistance.filter(x=>x.residentId===r.id&&!x.archived).length;
 const balance=`<section class="card stack"><div class="profileSummary">${canIdentity?portrait(r):''}<div><h2>Citizen profile</h2><div class="row">${pill(r.status)}<span class="minor">${e(r.id)}</span></div></div></div>
 <div class="formgrid">${item('Gender',r.gender==='Self-described'?r.genderNote||r.gender:r.gender)}${item('Age',age==null?r.age:String(age)+' years')}${item('Date of birth',r.dob?format(r.dob):'—')}${item('Ward',r.locality)}${item('Polling part',r.booth)}${item('Preferred language',r.language)}${item('Verified household',members?.id||'Awaiting association')}${item('Service contact consent',r.contact)}${item('Linked cases',String(relatedCases))}${item('Scheme assistance records',String(relatedAid))}</div>
 <p>${e(r.description||'Citizen service record.')}</p></section>`;
 const opt=`<details class="card identityData"><summary>Optional personal and contact information</summary><div class="formgrid" style="margin-top:10px">${item('Anniversary',r.anniversary?format(r.anniversary):'—')}${item('Blood group (self-reported)',r.bloodGroup)}${item('Residential address',r.address)}${item('PIN code',r.pin)}${item('Mobile',r.mobile)}${item('Email',r.email)}${item('Emergency contact',r.emergencyName)}${item('Emergency phone',r.emergencyPhone)}${item('Accessibility support',r.accessibility)}</div></details>`;
 const ids=canIdentity?`<details class="card identityData"><summary>Identity verification</summary><div class="formgrid" style="margin-top:10px">${item('Voter ID / EPIC',maskEpic(r.epic))}${item('Aadhaar',maskAadhaar(r.aadhaarLast4))}${item('Document check',r.identityStatus||'Not checked')}</div>${r.epic?`<details><summary>Reveal voter ID in this view</summary><p>${e(r.epic)}</p></details>`:''}</details>`:'';
 return balance+opt+ids+(members?familyCards(members,r.id):empty('A verified family link has not been recorded for this citizen.'));
}
async function saveProfile(id,f){
 requireValue(identityEditor(),'This role cannot modify the citizen register.');
 const old=getPerson(id),next={...old,id:id||uid('CIT'),date:old?.date||today(),...fields(f,['title','locality','booth','age','language','contact','status','owner','description',...profileFields])};
 requireValue(next.title&&localities.includes(next.locality)&&ownerIsValid(next.owner,old?.owner)&&next.owner,'Enter a name, ward and office owner.');
 requireValue(next.booth==='Unassigned'||pollingParts.some(x=>x.id===next.booth&&x.ward===next.locality),'Choose a polling part in the selected ward.');
 const age=completedAge(next.dob,today());
 if(next.dob){requireValue(age!=null&&age<=125,'Enter a valid date of birth.');next.age=ageBand(age);}
 if(next.anniversary)requireValue(next.anniversary<=today()&&(!next.dob||completedAge(next.dob,next.anniversary)>=18),'Enter an anniversary date through today and after adulthood.');
 next.epic=next.epic.toUpperCase().replace(/\s/g,'');
 requireValue(!next.epic||/^[A-Z]{3}[0-9]{7}$/.test(next.epic)||!isPrivate&&/^DEMO-[0-9]{7}$/.test(next.epic),'Enter a voter ID in the format ABC1234567, or leave it blank.');
 requireValue(!next.epic||!data.peopleRecords.some(x=>!x.archived&&x.id!==next.id&&x.epic===next.epic),'This voter ID is already in the citizen register.');
 requireValue(!next.aadhaarLast4||/^\d{4}$/.test(next.aadhaarLast4),'Enter only the final four Aadhaar digits.');
 requireValue(!next.pin||/^\d{6}$/.test(next.pin),'Enter a six-digit PIN code.');
 for(const key of ['mobile','emergencyPhone'])requireValue(!next[key]||/^\+?[0-9 ()-]{8,18}$/.test(next[key]),'Enter a valid contact phone number.');
 const file=f.get('portrait');
 if(file?.size)next.photo=await fitPhoto(file);
 else if(f.has('removePortrait'))delete next.photo;
 const proposal=profileFamilyProposal(next,f);
 const i=data.peopleRecords.findIndex(x=>x.id===next.id);
 if(i>=0)data.peopleRecords[i]=next;else data.peopleRecords.unshift(next);
 applyProfileFamily(proposal);
 audit('Citizen service profile saved',next.id);
 return finish('people','view',next.id,proposal?'Citizen saved. Family link submitted for review.':'Citizen profile saved.');
}
function refreshAge(){
 const f=appEl.querySelector('form[data-form="people-save"]');
 const area=f?.querySelector('[data-age-preview]');
 if(!area)return;
 const years=completedAge(f.elements.dob?.value,today());
 area.textContent=years==null?'Age is calculated when a date of birth is entered.':years+' years · '+ageBand(years);
}
function effectiveFamilyFor(p){
 const direct=data.households.find(h=>!h.archived&&h.status!=='Inactive'&&h.members.some(m=>m.residentId===p.id&&m.status==='Verified'));
 if(direct)return direct;
 if(isPrivate||!p.household||data.households.some(h=>h.id===p.household))return null;
 return modelHousehold(p.household);
}
function householdById(id){
 const saved=data.households.find(h=>h.id===id);
 return saved?(!saved.archived?saved:null):(!isPrivate?modelHousehold(id):null);
}
const verifiedMembers=(h)=>h.members.filter(x=>x.status==='Verified');
function familyCards(h,personId=''){
 const people=verifiedMembers(h);
 const links=(h.connections||[]).filter(x=>x.status==='Verified'&&people.some(m=>m.residentId===x.from)&&people.some(m=>m.residentId===x.to));
 const name=(id)=>getPerson(id)?.title||id;
 const link=(id)=>roleMenus().includes('people')?button('View citizen profile',route('people','view',id),'view'):'';
 return `<section class="card stack"><div class="surfaceTitle"><h2>Family and household connections</h2>${personId&&roleMenus().includes('households')?button('Open household',route('households','view',h.id),'people'):''}</div>
 <p>${e(h.title)} · ${e(h.id)} · ${people.length} verified members</p>
 <div class="familyCards">${people.map(m=>`<article class="familyTile stack"><div class="row between"><strong>${e(name(m.residentId))}</strong>${m.residentId===personId?pill('Current profile'):''}</div><small>${e(m.residentId)} · ${e(m.relation)}</small><div class="familyLink">${link(m.residentId)}</div></article>`).join('')}</div>
 ${links.length?table(['Family member','Relationship to','Family member'],links.map(x=>[e(name(x.from)),e(x.relation),e(name(x.to))])):''}
 </section>`;
}
function connectionForm(h){
 const members=verifiedMembers(h);
 if(members.length<2)return empty('Verify at least two members before recording a direct family connection.');
 const choose=(label,key,index)=>`<label>${label}<select name="${key}" required>${members.map((m,i)=>`<option value="${e(m.residentId)}" ${i===index?'selected':''}>${e(getPerson(m.residentId)?.title||m.residentId)} · ${e(m.residentId)}</option>`).join('')}</select></label>`;
 return form('household-connection',h.id,
  choose('Family member','from',0)+choose('Related family member','to',1)+select('First member is the following to the second','relation',Object.keys(familyRelations))+
  area('Verification note','note')+check('I verified the relationship and confirmed consent.','confirmed'),submit('Save family connection')+button('Back to household',route('households','view',h.id),'people'));
}
function saveConnection(id,f){
 requireValue(mode==='office'&&['supervisor','steward'].includes(loginRole),'Only a household reviewer can confirm relationships.');
 const h=householdById(id),from=str(f,'from'),to=str(f,'to'),relation=str(f,'relation'),note=str(f,'note');
 const members=h?verifiedMembers(h):[];
 requireValue(h&&from!==to&&members.some(m=>m.residentId===from)&&members.some(m=>m.residentId===to),'Select two different verified household members.');
 requireValue(Object.hasOwn(familyRelations,relation)&&note&&f.has('confirmed'),'Select a relationship and confirm verification.');
 const next={from,to,relation,inverse:familyRelations[relation],note,date:today(),status:'Verified'};
 const existing=h.connections||[];
 h.connections=[...existing.map(x=>x.status==='Verified'&&([x.from,x.to].includes(from)&&[x.from,x.to].includes(to))?{...x,status:'Replaced'}:x),next];
 if(!data.households.some(x=>x.id===id))data.households.push(h);
 audit('Family relationship verified',id+' · '+from+' / '+to);
 return finish('households','view',id,'Family connection saved.');
}

function workUpdates(r){
 return r.updates||[];
}
function canUpdateWork(){
 return mode==='office'&&['supervisor','case'].includes(loginRole)||mode==='field'&&loginRole==='field';
}
function phase(status){
 return ['Planned','In progress','Verification','Completed'].includes(status)?status:'In progress';
}
function workUpdateForm(r){
 const field=mode==='field';
 return frame(title(field?'Submit field progress':'Record development progress',r.title)+form('work-progress',r.id,
  textField('Inspection or progress date','observedOn',today(),{type:'date',extra:'max="'+today()+'"'})+
  textField('Physical progress (%)','progress',r.progress||0,{type:'number',extra:'min="0" max="100" step="1"'})+
  select('Work status','status',statuses.projects,phase(r.status))+
  textField('Milestone reached','milestone',r.milestone,{extra:'maxlength="150"'})+
  textField('Next milestone','nextMilestone','',{required:false,extra:'maxlength="150"'})+
  textField('Next milestone target','nextTarget',r.nextTarget||'',{type:'date',required:false})+
  textField('Spend to date (INR)','spent',r.spent??'',{type:'number',required:false,extra:'min="0" step="1"'})+
  textField('Department / inspection reference','reference','',{required:false,extra:'maxlength="90"'})+
  select('Issue severity','risk',['None','Watch','Blocked'],'None')+
  area('Progress evidence or blockers','note')+file('Inspection evidence reference (optional)','.pdf,image/*')+
  (field?'':profileBox('Public progress and ward notification',area('Public summary (optional)','publicMessage','',false)+
    check('Publish public progress and notify the ward in-app','publish')+
    `<fieldset class="wide"><legend>Optional delivery previews</legend><div class="row">${['WhatsApp','SMS','Email'].map(c=>check(c,'notify',false,c)).join('')}</div></fieldset>`)),
  submit(field?'Submit for verification':'Save progress')+button('Back to work',route('projects','view',r.id),'map')),
  field?'Field observations go into the office review queue. The public project status changes only after office approval.':'Record physical completion separately from spend. Add a public summary to publish a ward notification. WhatsApp, SMS and email previews are simulated.');
}
function reviewWorkForm(r,eventId){
 const u=workUpdates(r).find(x=>x.id===eventId&&x.review==='Pending');
 if(!u||mode!=='office'||!canUpdateWork())return frame(title('Progress review unavailable')+button('Open work',route('projects','view',r.id),'map'),modules.projects[2]);
 return frame(title('Review field progress',r.title)+`<section class="card stack"><div class="formgrid">${item('Reported completion',u.progress+'%')}${item('Inspected on',format(u.observedOn))}${item('Milestone',u.milestone)}${item('Reported status',u.status)}${item('Inspection reference',u.reference)}${item('Risk',u.risk)}</div><p>${e(u.note)}</p></section>`+
  form('work-review',r.id,textField('Progress reference','event',u.id,{extra:'readonly'})+
   select('Review decision','decision',['Approve progress','Return for clarification'],'Approve progress')+
   area('Review note','reviewNote')+profileBox('Public progress and ward notification',
    area('Public summary (optional)','publicMessage','',false)+check('Publish public progress and notify the ward in-app','publish')+
    `<fieldset class="wide"><legend>Optional delivery previews</legend><div class="row">${['WhatsApp','SMS','Email'].map(c=>check(c,'notify',false,c)).join('')}</div></fieldset>`,false),
   submit('Save progress review')+button('Back to work',route('projects','view',r.id),'map')),
  'Approving applies the reported milestone to the project. Returned reports stay in the internal timeline.');
}
function applyWorkProgress(r,u){
 r.publicBaseline??={progress:r.progress,status:r.status,milestone:r.milestone};
 r.progress=u.progress;r.status=u.status;r.milestone=u.milestone;r.nextTarget=u.nextTarget;r.nextMilestone=u.nextMilestone;r.risk=u.risk;
 if(u.spent!==''&&u.spent!=null)r.spent=u.spent;
 r.progressDate=u.observedOn;
}
function publishWork(r,u,f){
 if(!f.has('publish'))return;
 const message=str(f,'publicMessage');
 u.publicMessage=message;u.publishedAt=now();u.noticeId=uid('OFF');
 const instant=new Date(Date.now()-120000);
 const time=new Intl.DateTimeFormat('en-GB',{hour:'2-digit',minute:'2-digit',timeZone:'Asia/Kolkata',hourCycle:'h23'}).format(instant);
 const start=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Kolkata',year:'numeric',month:'2-digit',day:'2-digit'}).format(instant);
 data.officeNotices.unshift({id:u.noticeId,title:'Work update · '+r.title,issuer:'MLA Office',category:'Public works',status:'Published',language:'en',audience:r.locality,start,time,repeat:'Once',end:'',message,variants:{},projectId:r.id});
 const selected=f.getAll('notify').filter(c=>['WhatsApp','SMS','Email'].includes(c));
 for(const ch of selected)data.deliveryTests.unshift({id:uid('DLY')+'-'+ch.toUpperCase(),title:ch+' · Work progress',channel:ch,recipient:'Ward notification preview',status:'Queued',reference:r.id,date:today(),message});
}
function saveWorkProgress(kind,id,f){
 const r=data.projects.find(x=>x.id===id&&!x.archived);
 requireValue(r&&canUpdateWork(),'Open a work you can update.');
 const review=kind==='work-review',publish=f.has('publish'),message=str(f,'publicMessage');
 const field=mode==='field';
 requireValue(!field||!publish,'Field updates are reviewed by the office.');
 requireValue(!publish||message,'Enter a public summary before sending a ward notice.');
 requireValue(publish||!f.getAll('notify').length,'Select public notification before adding delivery previews.');
 if(review){
  const u=workUpdates(r).find(x=>x.id===str(f,'event')&&x.review==='Pending');
  const approval=str(f,'decision')==='Approve progress';
  requireValue(u&&!field&&str(f,'reviewNote'),'Select a pending observation and enter a review note.');
  requireValue(approval||!publish,'Only approved progress can be published.');
  if(approval){
   requireValue(!r.progressDate||u.observedOn>=r.progressDate,'This observation predates current progress. Ask for a current inspection.');
   applyWorkProgress(r,u);publishWork(r,u,f);
  }
  u.review=approval?'Verified':'Returned';u.reviewNote=str(f,'reviewNote');u.reviewedAt=now();
  audit('Work progress '+u.review.toLowerCase(),r.id+' · '+u.id);
  return finish('projects','view',r.id,publish?'Progress approved and ward notice published.':'Progress review saved.');
 }
 const detail=fields(f,['observedOn','progress','status','milestone','nextMilestone','nextTarget','spent','reference','risk','note']);
 const u={...detail,id:uid('PROG'),loggedAt:now(),review:field?'Pending':'Verified',attachment:attachment(f)};
 u.progress=Number(detail.progress);u.spent=detail.spent===''?'':Number(detail.spent);
 requireValue(detail.progress!==''&&Number.isInteger(u.progress)&&u.progress>=0&&u.progress<=100&&u.milestone&&u.note,'Enter a progress value, milestone and progress note.');
 requireValue(u.observedOn&&u.observedOn<=today()&&(!r.progressDate||u.observedOn>=r.progressDate),'Use an inspection date between the last accepted update and today.');
 requireValue(!u.nextTarget||!u.nextMilestone||u.nextTarget>=u.observedOn,'The next milestone target must follow the inspection date.');
 requireValue(u.spent===''||Number.isFinite(u.spent)&&u.spent>=0&&(!r.budget||u.spent<=r.budget),'Recorded spend must be within the approved budget.');
 requireValue(u.status==='Completed'?u.progress===100:u.status==='Planned'?u.progress===0:true,'Match completion to status. Completed work must be 100% and planned work 0%.');
 if(!field){applyWorkProgress(r,u);publishWork(r,u,f);}
 r.updates=[u,...workUpdates(r)];
 audit(field?'Field progress submitted':'Work progress recorded',r.id+' · '+u.progress+'%');
 return finish('projects','view',r.id,publish?'Progress saved and ward notice published.':field?'Field progress submitted for review.':'Development progress saved.');
}
function updateCard(r,u){
 const publicView=['public','citizen'].includes(mode);
 const text=publicView?u.publicMessage:u.note;
 const reviewButton=!publicView&&mode==='office'&&canUpdateWork()&&u.review==='Pending'?button('Review field progress',route('projects','review-'+u.id,r.id),'check','primary'):'';
 return `<article class="card stack workProgress ${u.publicMessage?'publicUpdate':''}"><div class="row between"><div><b>${e(u.milestone)}</b><small class="subline">${format(u.observedOn)} · ${e(r.locality)}</small></div><div class="row">${pill(u.status)}${publicView?'':pill(u.review)}<strong>${u.progress}%</strong></div></div>
  <p>${e(text)}</p>${publicView?'':`<div class="formgrid">${item('Next milestone',u.nextMilestone)}${item('Target',format(u.nextTarget))}${item('Issue severity',u.risk)}${u.reference?item('Inspection reference',u.reference):''}${u.attachment?item('Evidence reference',u.attachment):''}</div>${u.reviewNote?`<p>Review · ${e(u.reviewNote)}</p>`:''}${u.noticeId?`<p class="minor">Ward notification · ${e(u.noticeId)}</p>`:''}`}${reviewButton}</article>`;
}
function workTimeline(r){
 const visible=workUpdates(r).filter(u=>!isCitizen||u.publicMessage);
 return `<section class="stack"><div class="surfaceTitle"><h2>Development progress timeline</h2>${canUpdateWork()?button(mode==='field'?'Submit field progress':'Record progress',route('projects','progress',r.id),'plus','primary'):''}</div>
  ${visible.length?visible.map(u=>updateCard(r,u)).join(''):empty('No progress entries are available yet.')}</section>`;
}
function developmentFeed(){
 const updates=records('projects').flatMap(r=>workUpdates(r).filter(u=>!isCitizen||u.publicMessage).map(u=>({...u,project:r,title:r.title,locality:r.locality,owner:r.owner,date:u.observedOn}))).sort((a,b)=>(b.loggedAt||b.date).localeCompare(a.loggedAt||a.date));
 const selected=sift('work-updates',updates);
 const pg=controls('work-updates',selected,{capture:'Development progress updates',columns:['Work','Ward','Inspection date','Progress','Status','Milestone'],serialize:u=>[u.title,u.locality,u.observedOn,u.progress+'%',u.status,u.milestone]});
 return frame(title('Development progress updates',isCitizen?'Latest published ward progress and milestones.':'Recent inspections, verified milestones and updates awaiting review.')+
  `<section class="card">${filterBar('work-updates',statuses.projects)}</section>${pg.slice.length?pg.slice.map(u=>`<div class="stack"><div class="surfaceTitle"><h3>${e(u.title)}</h3>${button('Open work',route('projects','view',u.project.id),'map')}</div>${updateCard(u.project,u)}</div>`).join(''):empty('No progress updates match the filters.')}${pg.foot}`,
  'Filter by ward, status or inspection date. Open the work to see its milestone history.');
}
const localFaqKey='jan360-faq-demo-v1';
const localMlaKey='jan360-mla-config-demo-v1';
const realAdmin=mode==='admin'&&new URLSearchParams(location.search).get('manage')==='platform';
let platformAccess=null, platformFaqs=[], publicFaqs=[], hiddenFaqs=[];
let wizardStep=0,wizardDraft={modules:[...supportedModules],language:'en',noticeMode:'In-app only'};
let lastMla=null, managedMla=[];
const desktopSignIn='/signin-with-chatgpt?return_to='+encodeURIComponent('/admin/?manage=platform');
async function platformRequest(path,method='GET',payload){
 const r=await fetch('/api/platform/'+path,{method,headers:payload?{'Content-Type':'application/json'}:undefined,body:payload?JSON.stringify(payload):undefined,cache:'no-store'});
 const body=await r.json().catch(()=>({}));
 if(!r.ok)throw Object.assign(Error(body.error||'Platform settings are unavailable.'),{status:r.status});
 return body;
}
async function loadHelpData(){
 try {
  if(realAdmin){
   await platformRequest('access');
   platformAccess={allowed:true};
   loginRole='platform';
   const r=await platformRequest('faqs?manage=1');
   platformFaqs=r.faqs;
   const listing=await platformRequest('mla');managedMla=listing.workspaces||[];
   render(false);
   return;
  }
  const r=await platformRequest('faqs');
  publicFaqs=r.faqs||[];hiddenFaqs=r.hidden||[];
  if(current()[0]==='faq'&&(!current()[1]||mode!=='admin'))render(false);
 }catch(err){if(realAdmin){platformAccess={allowed:false,status:err.status,error:err.message};render(false);}}
}
const faqLabel=(key)=>apps[key]?.name||key;
const mergeFaqs=(base,overrides)=>[...new Map([...base,...overrides].map(x=>[x.id,x])).values()];
function faqPage(action,id){
 const manage=mode==='admin'&&loginRole==='platform';
 const overrides=realAdmin?platformFaqs:(readStorage(localFaqKey)||[]);
 const effective=manage?mergeFaqs(initialFaqs,overrides):mergeFaqs(initialFaqs.filter(f=>!hiddenFaqs.includes(f.id)),mergeFaqs(publicFaqs,overrides));
 const f=filters.faq||{};
 const r=effective.find(x=>x.id===id);
 const actions=manage?`<div class="row">${button('Add FAQ',route('faq','new'),'plus','primary')}${!realAdmin?button('Manage published FAQs',desktopSignIn,'shield'):''}</div>`:'';
 if(manage&&(action==='new'||action==='edit'&&r)){
  const audience=(r?.apps||faqApps);
  return frame(title(r?'Edit frequently asked question':'Add frequently asked question')+form('faq-save',id||'',
   textField('Question','question',r?.question,{wide:true,extra:'maxlength="140"'})+
   select('Category','category',faqCategories,r?.category||faqCategories[0])+
   select('Language','language',Object.values(languages),languages[r?.language||'en'])+
   select('Publication status','status',['Draft','Published','Archived'],r?.status||'Draft')+
   `<fieldset class="wide"><legend>Show in these applications</legend><div class="formgrid">${faqApps.map(app=>check(faqLabel(app),'apps',audience.includes(app),app)).join('')}</div></fieldset>`+
   area('Answer','answer',r?.answer),submit('Save FAQ')+cancel('faq')),
   'Publish to one or more applications. Draft and archived items are visible only to an administrator.');
 }
 const q=f.q?.trim().toLowerCase()||'';
 const list=effective.filter(x=>(manage||x.status==='Published'&&x.apps.includes(mode))&&(!q||(x.question+' '+x.answer).toLowerCase().includes(q))&&(!f.status||x.status===f.status)&&(!f.category||x.category===f.category));
 const ordered=list.sort((a,b)=>Number(b.language===currentLanguage())-Number(a.language===currentLanguage())||a.question.localeCompare(b.question));
 return frame(title(manage?'FAQ management':'Frequently asked questions',manage?(realAdmin?'Published updates are shared across the suite.':'Changes here apply to the sample apps in this browser.'):app.name,actions)+
  `<section class="card"><div class="filters"><input data-filter="faq" data-field="q" aria-label="Search FAQs" placeholder="Search questions and answers" value="${e(f.q||'')}">${filterInput('faq','category','All categories',faqCategories,f.category)}${manage?filterInput('faq','status','All statuses',['Draft','Published','Archived'],f.status):''}</div>
  ${ordered.length?ordered.map(x=>`<div class="faqEntry"><details><summary>${e(x.question)}</summary><p>${e(x.answer)}</p></details>${manage?`<div class="row" style="margin-top:7px"><span class="minor">${e(x.category)} · ${e(languages[x.language])} · ${e(x.apps.map(faqLabel).join(', '))}</span>${pill(x.status)}${button('Edit FAQ',route('faq','edit',x.id),'edit')}</div>`:''}</div>`).join(''):'<p>No FAQs match your search.</p>'}</section>`,
  'Search by question, answer or category. Expand a question to read the answer.');
}
async function saveFaq(id,f){
 requireValue(mode==='admin'&&loginRole==='platform','Platform administrator access is required.');
 const x={id:id||uid('FAQ'),...fields(f,['question','answer','category','status']),language:Object.entries(languages).find(([,v])=>v===str(f,'language'))?.[0]||'en',apps:f.getAll('apps')};
 requireValue(x.question&&x.answer&&x.apps.length,'Enter the question, answer and at least one application.');
 if(realAdmin){await platformRequest('faqs','PUT',x);platformFaqs=mergeFaqs(platformFaqs,[x]);}
 else localStorage.setItem(localFaqKey,JSON.stringify(mergeFaqs(readStorage(localFaqKey)||[],[x])));
 return finish('faq','','','FAQ saved.');
}
function mlaWizard(){
 const action=current()[1];
 const d=wizardDraft,o={required:false};
 if(lastMla&&action==='complete'){
  return frame(title('MLA workspace created',lastMla.name)+`<section class="card stack">${item('Constituency code',lastMla.code)}${item('Setup type',realAdmin?'Private workspace':'Sample workspace')}${realAdmin?'<p>Access is ready for the configured owner and team when they sign in with their ChatGPT accounts.</p>':'<p>This sample is now available in the constituency selector on sign-in.</p>'}</section>`+button('Back to workspace setup',route('mla'),'office'),modules.mla[2]);
 }
 if(action!=='new'){
  const rows=realAdmin?managedMla:Object.values(demoWorkspaces);
  return frame(title('MLA workspace setup','Set up office geography, staff access, service modules and publishing defaults.',
   `<div class="row">${button(realAdmin?'Set up MLA workspace':'Start demo wizard',route('mla','new'),'plus','primary')}${!realAdmin?button('Provision private workspace',desktopSignIn,'shield'):''}</div>`)+
   `<section class="card"><h2>Setup checklist</h2>${mlaSteps.map((x,i)=>`<div class="entry"><strong>${e(x)}</strong><p>${['Assign the assembly constituency, local body, ward and polling-part counts.','Choose the owner and optional representative, case officer and data steward.','Set the default language, enabled service modules and delivery mode.','Confirm isolation and create the workspace.'][i]}</p></div>`).join('')}</section>`+
   `<section class="card"><h2>${realAdmin?'Provisioned MLA offices':'Sample offices in this browser'}</h2>${rows.length?table(['Name','Assembly constituency','Code'],rows.map(x=>[e(x.name),e(x.assembly),e(x.code)])):'<p>No MLA offices have been provisioned through this wizard.</p>'}</section>`,
   modules.mla[2]);
 }
 const panel=wizardStep===0?textField('Office workspace name','name',d.name)+textField('Representative name','representative',d.representative)+textField('Assembly constituency','assembly',d.assembly)+textField('Unique constituency code','code',d.code,{extra:'pattern="[A-Za-z0-9-]{3,24}" maxlength="24"'})+
   textField('State','state',d.state||'Goa')+textField('District','district',d.district)+textField('Local body','localBody',d.localBody,o)+
   textField('Wards in scope','wardCount',d.wardCount||30,{type:'number',extra:'min="1" max="1000"'})+textField('Polling parts in scope','boothCount',d.boothCount||120,{type:'number',extra:'min="1" max="10000"'})+
   textField('Representative term starts','termStart',d.termStart,{...o,type:'date'})+textField('Representative term ends','termEnd',d.termEnd,{...o,type:'date'}):
  wizardStep===1?textField('Office owner sign-in email','ownerEmail',d.ownerEmail,{required:realAdmin,type:'email'})+
   textField('Representative sign-in email','representativeEmail',d.representativeEmail,{...o,type:'email'})+
   textField('Case officer sign-in email','officerEmail',d.officerEmail,{...o,type:'email'})+textField('Data steward sign-in email','stewardEmail',d.stewardEmail,{...o,type:'email'})+
   textField('Office contact (optional)','contact',d.contact,o):
  wizardStep===2?select('Default language','language',Object.values(languages),languages[d.language])+
   select('Notification mode','noticeMode',['In-app only','In-app and delivery previews'],d.noticeMode)+
   `<fieldset class="wide"><legend>Enable service modules</legend><div class="formgrid">${supportedModules.map(x=>check(x,'modules',d.modules.includes(x),x)).join('')}</div></fieldset>`:
  `<div class="wide formgrid">${item('Workspace',d.name)}${item('Representative',d.representative)}${item('Constituency',d.code+' · '+d.assembly)}${item('District and state',d.district+', '+d.state)}${item('Coverage',d.wardCount+' wards · '+d.boothCount+' polling parts')}${item('Owner',d.ownerEmail||'Sample owner')}${item('Language',languages[d.language])}${item('Enabled modules',d.modules.join(', '))}${item('Notification mode',d.noticeMode)}</div>`+
   check('I confirm this office should have a separate workspace and member list.','confirmed');
 const steps=`<div class="wizard-steps" aria-label="Setup progress">${mlaSteps.map((x,i)=>`<span ${i===wizardStep?'aria-current="step"':''}>${i+1}. ${e(x)}</span>`).join('')}</div>`;
 return frame(title('Set up an MLA workspace',mlaSteps[wizardStep])+steps+
  form('mla-step','',panel,`<button type="button" class="btn" data-wizard-back>${wizardStep?'Back':'Cancel'}</button>`+submit(wizardStep===3?'Create workspace':'Continue')),
  'Review each step before submitting. The selected owner can open the private workspace after signing in with the configured address.');
}
async function nextMla(f){
 requireValue(mode==='admin'&&loginRole==='platform','Platform administrator access is required.');
 if(wizardStep===0){
  const v=fields(f,['name','representative','assembly','code','state','district','localBody','wardCount','boothCount','termStart','termEnd']);
  v.code=v.code.toUpperCase();
  requireValue(v.name&&v.representative&&v.assembly&&/^[A-Z0-9-]{3,24}$/.test(v.code)&&v.state&&v.district,'Complete the office profile and constituency code.');
  requireValue(!v.termStart||!v.termEnd||v.termStart<=v.termEnd,'The term end must follow the start date.');
  Object.assign(wizardDraft,v);
 }else if(wizardStep===1){
  const v=fields(f,['ownerEmail','representativeEmail','officerEmail','stewardEmail','contact']);
  const email=[v.ownerEmail,v.representativeEmail,v.officerEmail,v.stewardEmail].map(x=>x.toLowerCase()).filter(Boolean);
  requireValue((!realAdmin||v.ownerEmail)&&new Set(email).size===email.length,'Enter an owner and use a distinct email for each invited role.');
  Object.assign(wizardDraft,v);
 }else if(wizardStep===2){
  const mods=f.getAll('modules');requireValue(mods.length,'Enable at least one service module.');
  Object.assign(wizardDraft,{modules:mods,noticeMode:str(f,'noticeMode'),language:Object.entries(languages).find(([,n])=>n===str(f,'language'))?.[0]||'en'});
 }else{
  requireValue(f.has('confirmed'),'Confirm the separate workspace before creating it.');
  const d=wizardDraft;
  if(realAdmin){lastMla=await platformRequest('mla','POST',d);managedMla.unshift(lastMla);}
  else{
   requireValue(!Object.values(demoWorkspaces).some(w=>w.code===d.code),'That constituency code is already used.');
   const id='mla-demo-'+d.code.toLowerCase();
   const {ownerEmail,representativeEmail,officerEmail,stewardEmail,...info}=d;
   lastMla={...info,id,custom:true};
   const items=readStorage(localMlaKey)||[];
   localStorage.setItem(localMlaKey,JSON.stringify([...items,lastMla]));
   demoWorkspaces[id]=lastMla;
  }
  wizardStep=0;wizardDraft={modules:[...supportedModules],language:'en',noticeMode:'In-app only'};
  return finish('mla','complete','','Workspace created.');
 }
 wizardStep++;render();
}
function renderPlatformAccess(){
 const text=platformAccess?.allowed===false?platformAccess.error:'Checking platform administration access…';
 return `<main class="hub stack"><header class="mast">${brand()}</header>${title('Private platform administration')}${empty(text)}<div class="row">${platformAccess?.status===401?button('Sign in with ChatGPT',desktopSignIn,'shield','primary'):''}${button('Open sample platform administration','/admin/','office')}</div>${info('Published FAQ and private MLA workspace controls are available to the platform administrator.')}</main>`;
}
function mediaField(r){
 return textField('YouTube video link (optional)','youtube',r?.videoId?'https://youtu.be/'+r.videoId:'',{wide:true,required:false,extra:'maxlength="240" placeholder="https://youtu.be/…"'});
}
function embedVideo(value,titleText){
 const id=youtubeId(value);
 if(!id)return '';
 return `<details class="embed-wrap" data-video="${e(id)}" data-video-title="${e(titleText)}"><summary>${icon('view')} Watch video</summary><div data-video-slot></div></details>`;
}
function assignVideo(r,f){
 if(!f.has('youtube'))return;
 const key=youtubeId(str(f,'youtube'));
 requireValue(key!==null,'Enter a valid HTTPS YouTube link or video ID.');
 r.videoId=key;
}
function recapFrom(r){
 return r.recap||(!currentWorkspace&&r.status==='Completed'&&r.id==='PRO-105'?{
  status:'Published',attendance:42,outcomes:'Residents received programme information and follow-up support from the ward office.',
  followUp:'Contact the service desk for future dates and the document checklist.',
  galleries:[{src:'/assets/banner-welfare.webp',caption:'Illustrative service desk image'}]
 }:null);
}
function recapSection(r){
 const x=recapFrom(r);
 const editable=mode==='office'&&canEdit('programmes',r)&&r.status==='Completed';
 if(!editable&&x?.status!=='Published')return '';
 return `<section class="card stack"><div class="surfaceTitle"><h2>After the programme</h2>${editable?button(x?'Edit recap':'Write programme recap',route('programmes','recap',r.id),'edit'):''}</div>
 ${x&&(editable||x.status==='Published')?`<div class="row">${pill(x.status)}<span class="minor">${e(x.attendance)} attended${x.publishedOn?' · '+format(x.publishedOn):''}</span></div><p>${e(x.outcomes)}</p>${x.followUp?`<p><strong>Follow-up</strong> ${e(x.followUp)}</p>`:''}${x.galleries?.length?`<div class="recap-gallery">${x.galleries.filter(p=>safePortrait(p.src)||p.src==='/assets/banner-welfare.webp').map(p=>`<figure><img loading="lazy" src="${e(p.src)}" alt="${e(p.caption||'Programme recap photo')}">${p.caption?`<figcaption>${e(p.caption)}</figcaption>`:''}</figure>`).join('')}</div>`:''}${embedVideo(x.videoId,r.title+' recap')}`:'<p>Publish attendance, outcomes and any approved photos after the programme.</p>'}
 </section>`;
}
function recapPage(r){
 const x=recapFrom(r);
 return frame(title('Programme recap',r.title)+form('programme-recap',r.id,
  textField('Attendance','attendance',x?.attendance||r.attendance||0,{type:'number',extra:'min="0" max="50000" step="1"'})+
  select('Visibility','status',['Draft','Published'],x?.status||'Draft')+
  area('What happened and who benefited','outcomes',x?.outcomes)+area('Follow-up and next steps','followUp',x?.followUp,false)+mediaField(x)+
  `<fieldset class="wide"><legend>Programme photos</legend><div class="formgrid">${Array.from({length:3},(_,i)=>`<div class="stack"><label>Photo ${i+1}<input name="recapPhoto${i}" type="file" accept="image/jpeg,image/png,image/webp"></label>${textField('Caption or description','recapCaption'+i,x?.galleries?.[i]?.caption,{required:false,extra:'maxlength="140"'})}${x?.galleries?.[i]?check('Remove existing photo','recapRemove'+i):''}</div>`).join('')}</div></fieldset>`+
  check('I have permission to publish the selected photos.','photoConsent',x?.photoConsent),
  submit('Save recap')+button('Back to programme',route('programmes','view',r.id),'calendar')),
  'Write an outcome summary after the programme. Draft recaps are visible in the office. Published recaps can show photos with captions and an optional YouTube video.');
}
async function saveRecap(id,f){
 const r=data.programmes.find(x=>x.id===id&&!x.archived);
 requireValue(mode==='office'&&r?.status==='Completed'&&canEdit('programmes',r),'Choose a completed programme that you can edit.');
 const x={...fields(f,['status','outcomes','followUp']),attendance:Number(str(f,'attendance')),galleries:[],photoConsent:f.has('photoConsent')};
 requireValue(x.outcomes&&Number.isInteger(x.attendance)&&x.attendance>=0&&x.attendance<=50000,'Enter outcomes and a valid attendance count.');
 assignVideo(x,f);
 const before=recapFrom(r);
 for(let i=0;i<3;i++){
  const file=f.get('recapPhoto'+i);
  const src=file?.size?await fitPhoto(file,420):f.has('recapRemove'+i)?'':before?.galleries?.[i]?.src;
  if(src)x.galleries.push({src,caption:str(f,'recapCaption'+i)});
 }
 requireValue(x.status!=='Published'||!x.galleries.some(p=>p.src.startsWith('data:'))||x.photoConsent,'Confirm permission before publishing photos.');
 if(x.status==='Published')x.publishedOn=today();
 r.recap=x;r.attendance=x.attendance;
 audit('Programme recap '+x.status.toLowerCase(),r.id);
 return finish('programmes','view',r.id,x.status==='Published'?'Programme recap published.':'Programme recap draft saved.');
}
function citizenFamilyEditor(r){
 const h=r&&effectiveFamilyFor(r);
 return profileBox('Household and family association',
  `<p class="wide minor">${h?'Verified household · '+e(h.id)+' · '+e(h.title):'You can request a household link or a relationship to another citizen while saving this profile.'}</p>`+
  textField('Household reference (optional)','targetHousehold','',{required:false,extra:'maxlength="32" placeholder="H-01-0001"'})+
  textField('Related citizen reference (optional)','relatedCitizen','',{required:false,extra:'maxlength="32" placeholder="RES-000002"'})+
  select('Relationship (if requested)','familyRelation',['Choose relationship',...new Set([...relationships,...Object.keys(familyRelations)])],'Choose relationship',false)+
  area('Reason or verification note','familyReason','',false)+check('Consent was recorded for this request.','familyConsent'),
  false);
}
function profileFamilyProposal(r,f){
 const target=str(f,'targetHousehold').toUpperCase(),relatedId=str(f,'relatedCitizen').toUpperCase();
 if(!target&&!relatedId)return null;
 const relation=str(f,'familyRelation'),note=str(f,'familyReason');
 const related=relatedId?getPerson(relatedId):null;
 requireValue(!relatedId||related&&!related.archived&&related.id!==r.id,'Select a different active citizen in this workspace.');
 const relatedHouse=related&&effectiveFamilyFor(related);
 const h=target?householdById(target):relatedHouse;
 const old=effectiveFamilyFor(r);
 requireValue(h&&h.status!=='Inactive'&&(!related||relatedHouse?.id===h.id),'Choose an active household. The related citizen must be a verified member of it.');
 requireValue(!old||old.id===h.id,'End the existing household membership before requesting a different household.');
 requireValue(related||!old,'This citizen is already linked to that household.');
 requireValue(note&&f.has('familyConsent'),'Record the consent and reason for the family request.');
 requireValue(!data.householdRequests.some(x=>x.residentId===r.id&&x.status==='Needs review'),'This citizen already has a family request awaiting review.');
 requireValue(related?Object.hasOwn(familyRelations,relation):relationships.includes(relation),'Choose a relationship that fits the requested association.');
 return {h,request:{id:uid('LINK'),household:h.id,residentId:r.id,relation,otherResidentId:related?.id||'',existingLink:!!old,status:'Needs review',note,consentSource:'Reviewed consent form',requester:'Office citizen profile',date:today()}};
}
function applyProfileFamily(proposal){
 if(!proposal)return;
 const {h,request}=proposal;
 if(!data.households.some(x=>x.id===h.id))data.households.unshift(h);
 data.householdRequests.unshift(request);
 audit('Family link requested from citizen profile',request.id+' · '+request.residentId);
}
function approveProfileFamily(ticket,h,p){
 const current=effectiveFamilyFor(p);
 if(ticket.existingLink)requireValue(current?.id===h.id,'The citizen no longer has a verified link to this household.');
 else requireValue(!current,'This citizen already has a verified household. Review the current connection first.');
 const other=ticket.otherResidentId;
 if(other)requireValue(verifiedMembers(h).some(m=>m.residentId===other)&&Object.hasOwn(familyRelations,ticket.relation),'The other citizen must still be a verified member.');
 if(!ticket.existingLink){
  h.members.push({residentId:p.id,relation:relationships.includes(ticket.relation)?ticket.relation:'Other relative',status:'Verified',consent:true,date:today()});
  h.status='Verified';
 }
 if(other)h.connections=[...(h.connections||[]).map(x=>x.status==='Verified'&&[x.from,x.to].includes(p.id)&&[x.from,x.to].includes(other)?{...x,status:'Replaced'}:x),{from:p.id,to:other,relation:ticket.relation,inverse:familyRelations[ticket.relation],note:ticket.note,date:today(),status:'Verified'}];
}

let officeUsers=[];
const activeUsers=()=>currentWorkspace?officeUsers:demoStaff;
const ownerLabel=(id)=>{const p=activeUsers().find(x=>x.id===id);return p?p.name+' · '+p.role:id||'—';};
const fieldOwner=(id)=>id==='Field Coordinator'||activeUsers().some(x=>x.id===id&&x.role==='Field Coordinator');
function ownerSelect(label,key,value='',required=true){
 const users=activeUsers();
 const selected=value||(!currentWorkspace&&required?'Case Officer':'');
 const options=users.map(x=>[x.id,x.name+' · '+x.role]);
 if(selected&&!options.some(x=>x[0]===selected))options.unshift([selected,selected]);
 return `<label>${e(label)}<select name="${key}" ${required?'required':''}>${required?'<option value="">Choose…</option>':'<option value="Unassigned">Unassigned</option>'}${options.filter(x=>x[0]!=='Unassigned').map(([id,name])=>`<option data-no-translation value="${e(id)}" ${selected===id?'selected':''}>${e(name)}</option>`).join('')}</select></label>`;
}
function ownerIsValid(id,previous){
 return Boolean(id&&id!=='Unassigned'&&(id===previous||activeUsers().some(x=>x.id===id)));
}
async function loadAssignees(){
 try{officeUsers=(await workspaceApi('/'+encodeURIComponent(currentWorkspace)+'/assignees')).assignees||[];}
 catch{}
}
function staffPage(){
 const list=activeUsers();
 return frame(title('User master','Assignment directory for cases, tasks and assistance.',
  privateMeta?.role==='owner'?button('Manage workspace access',route('access'),'shield','primary'):'')+
  `<section class="card">${table(['User','Role','Reference'],list.map(x=>[native(x.name),e(x.role),native(x.id)]))}</section>`,
  'Case and task owners are selected from this workspace directory. The workspace owner manages live role grants in Access.');
}
const native=(v)=>`<span class="native-data" data-no-translation>${e(v??'—')}</span>`;
function taskEditor(r){
 const actions=[['heading','Heading'],['bold','Bold'],['italic','Italic'],['bullet','Bullets'],['number','Numbered list'],['check','Checklist'],['link','Link'],['code','Code']];
 return `<section class="editorbox wide"><div class="editorbar" role="toolbar" aria-label="Task formatting">${actions.map(([key,label])=>`<button type="button" class="btn" data-editor="${key}">${e(label)}</button>`).join('')}</div>
  <label>Task details<textarea name="description" data-task-editor maxlength="9000" required>${e(r?.description)}</textarea></label>
  <div class="task-preview"><details><summary>Preview</summary><div class="taskbody" data-task-preview data-no-translation>${taskMarkup(r?.description)}</div></details></div></section>`;
}
function editTaskText(buttonEl){
 const editor=buttonEl.closest('.editorbox'),field=editor.querySelector('[data-task-editor]'),a=editorActions[buttonEl.dataset.editor];
 if(!a)return;
 const [prefix,suffix,fallback]=a;
 const start=field.selectionStart||0,end=field.selectionEnd||0;
 const content=field.value.slice(start,end)||fallback;
 field.setRangeText(prefix+content+suffix,start,end,'end');
 if(!end||end===start)field.setSelectionRange(start+prefix.length,start+prefix.length+content.length);
 field.focus();renderTaskPreview(field);
}
function renderTaskPreview(field){
 const view=field.closest('.editorbox')?.querySelector('[data-task-preview]');
 if(view)view.innerHTML=taskMarkup(field.value);
}
const officeServices=()=>mode==='office'&&['supervisor','case','steward'].includes(loginRole);
const editCommunity=()=>mode==='office'&&['supervisor','case'].includes(loginRole);
const citizenService=()=>mode==='citizen'&&!currentWorkspace;
const jobOpen=(r)=>r.status==='Open'&&(!r.deadline||r.deadline>=today());
const rowOf=(key,id)=>data[key].find(x=>x.id===id&&!x.archived);
function bloodPage(action,id){
 const office=officeServices(),self=citizenService(),canManage=editCommunity();
 const donor=data.donorRecords.find(x=>x.residentId===demoResident);
 const r=rowOf('bloodRequests',id);
 const mine=r&&(office||self&&r.residentId===demoResident);
 if(action==='donor'&&self)return frame(title('Register as a blood donor')+form('blood-donor','',
  select('Blood group','group',donorGroups,donor?.group||'Not sure')+select('Locality','locality',localities,donor?.locality||localities[0])+
  select('Availability','status',['Available','Paused','Withdrawn'],donor?.status||'Available')+
  select('Preferred contact channel','channel',masterOptions('contactChannels',donor?.channel),donor?.channel||masterOptions('contactChannels')[0])+
  check('The office may contact me about donation coordination.','consent',donor?.consent),submit('Save donor registration')+cancel('blood')),
  'Registration is voluntary. The office uses consent and availability for coordination. You can pause or withdraw your registration.');
 if((action==='request'&&(self||canManage))||(action==='edit'&&r&&canManage))return frame(title(r?'Update assistance request':'Request blood donation assistance')+form('blood-request',r?.id||'',
   (canManage?textField('Citizen reference','residentId',r?.residentId,{extra:'placeholder="RES-000001"'}):'')+
   textField('Hospital or blood bank','facility',r?.facility)+select('Locality','locality',localities,r?.locality||localities[0])+
   select('Requested blood group','group',donorGroups,r?.group||'Not sure')+textField('Requested by date','needed',r?.needed||today(),{type:'date'})+
   (canManage?select('Status','status',aidStates,r?.status||'New')+ownerSelect('Case owner','owner',r?.owner,false):'')+
   area('Coordination note','description',r?.description,false)+check('The office may follow up about this request.','consent',r?.consent),submit('Save assistance request')+cancel('blood')),
   'Use this form to coordinate a request through the office. Enter the facility, requested group and needed date. Keep notes limited to coordination details.');
 if(action==='view'&&mine)return frame(title('Blood assistance request',r.id,canManage?button('Update request',route('blood','edit',id),'edit'):'')+
  `<section class="card stack"><div>${pill(r.status)}</div><div class="formgrid">${item('Hospital or blood bank',r.facility)}${item('Requested blood group',r.group)}${item('Locality',r.locality)}${item('Requested by date',format(r.needed))}${office?item('Case owner',ownerLabel(r.owner)):''}</div><p data-no-translation>${e(r.description)}</p></section>`,modules.blood[2]);
 const requests=office?data.bloodRequests:data.bloodRequests.filter(x=>x.residentId===demoResident);
 const list=sift('blood',requests);
 const pg=controls('blood',list,{capture:'Blood assistance activity',columns:['Reference','Requested group','Status','Date'],serialize:x=>[x.id,x.group,x.status,x.date]});
 const actions=`<div class="row">${self?button(donor?'Manage donor registration':'Register as a blood donor',route('blood','donor'),'blood','primary'):''}${self||canManage?button('Request assistance',route('blood','request'),'plus'):''}</div>`;
 const active=office?data.donorRecords.filter(x=>x.status==='Available'&&x.consent):[];
 return frame(title('Blood donation assistance',office?'Coordinate consented donors and track assistance cases.':'Register as a donor or request coordination support.',actions)+
  (office?`<section class="card"><h2>Consented donor availability</h2>${table(['Blood group','Available donors'],donorGroups.map(g=>[e(g),active.filter(x=>x.group===g).length]))}</section>`:donor?`<section class="card row between">${item('My donor registration',donor.group)}${pill(donor.status)}</section>`:'')+
  `<section class="card"><h2>Assistance requests</h2>${filterBar('blood',aidStates)}${list.length?table(['Reference','Hospital or blood bank','Blood group','Status','Actions'],pg.slice.map(x=>[native(x.id),native(x.facility),e(x.group),pill(x.status),act('View '+x.id,route('blood','view',x.id),'view')+(canManage?act('Edit '+x.id,route('blood','edit',x.id),'edit'):'')])):empty('No assistance requests match these filters.')}${pg.foot}</section>`,modules.blood[2]);
}
function saveBlood(kind,id,f){
 if(kind==='blood-donor'){
  requireValue(citizenService(),'Open the Citizen App to manage your registration.');
  const x={id:'DON-'+demoResident,residentId:demoResident,...fields(f,['group','locality','status','channel']),consent:f.has('consent'),date:today()};
  requireValue(donorGroups.includes(x.group)&&localities.includes(x.locality)&&masterOptions('contactChannels',data.donorRecords.find(r=>r.residentId===demoResident)?.channel).includes(x.channel)&&['Available','Paused','Withdrawn'].includes(x.status),'Review the donor registration fields.');
  if(x.status==='Available')requireValue(x.consent,'Confirm contact consent for an available donor.');
  if(x.status==='Withdrawn')x.consent=false;
  data.donorRecords=[...data.donorRecords.filter(r=>r.residentId!==demoResident),x];
  return finish('blood','','','Donor registration saved.');
 }
 const office=editCommunity(),old=rowOf('bloodRequests',id);
 requireValue(office||citizenService()&&!id,'This role cannot update that request.');
 const p=office?getPerson(str(f,'residentId').toUpperCase()):{id:demoResident};
 const x={...old,id:id||uid('BLOOD'),residentId:p?.id,...fields(f,['facility','locality','group','needed','description','owner']),date:old?.date||today(),status:office?str(f,'status')||'New':'New',consent:f.has('consent')};
 requireValue(p&&!p.archived&&x.facility&&x.needed&&x.consent&&donorGroups.includes(x.group)&&aidStates.includes(x.status),'Complete the facility, requested date and consent details.');
 requireValue(x.status!=='Assigned'||ownerIsValid(x.owner,old?.owner)&&x.owner,'Select a case owner from the user master.');
 if(old)data.bloodRequests[data.bloodRequests.indexOf(old)]=x;else data.bloodRequests.unshift(x);
 audit('Blood assistance request saved',x.id);
 return finish('blood','view',x.id,'Assistance request saved.');
}
function jobsPage(action,id){
 const office=officeServices(),self=citizenService(),write=editCommunity();
 const job=rowOf('jobs',id), application=rowOf('jobApplications',id);
 if(write&&(action==='new'||action==='edit'&&job)){
  return frame(title(job?'Edit job opportunity':'Announce a job opportunity')+form('job-save',job?.id||'',
   textField('Job title','title',job?.title,{wide:true})+textField('Employer or organiser','employer',job?.employer)+select('Employment type','type',masterOptions('employment',job?.type),job?.type||masterOptions('employment')[0])+
   select('Locality','locality',localities,job?.locality||localities[0])+textField('Application deadline','deadline',job?.deadline||today(),{type:'date'})+
   textField('Number of openings','vacancies',job?.vacancies||1,{type:'number',extra:'min="1" max="5000"'})+
   textField('Pay or stipend information (optional)','pay',job?.pay,{required:false})+select('Status','status',jobsStates,job?.status||'Draft')+
   area('Job description','description',job?.description)+area('Requirements','eligibility',job?.eligibility),submit('Save opportunity')+cancel('jobs')),
   'Only open opportunities accept new applications. Requirements help residents decide whether to apply.');
 }
 if(self&&action==='apply'&&job&&jobOpen(job)){
  const p=data.workProfiles.find(x=>x.residentId===demoResident);
  return frame(title('Apply for an opportunity',job.title)+form('job-apply',job.id,
   textField('Relevant skills','skills',p?.skills)+textField('Experience or qualification','experience',p?.experience)+
   file('Resume reference (optional)','.pdf,.doc,.docx')+area('Application note','description')+
   check('The office may review this information for this application.','consent'),submit('Submit application')+cancel('jobs')),modules.jobs[2]);
 }
 if(write&&application&&action==='review'){
  return frame(title('Review job application',application.id)+`<section class="card stack"><p data-no-translation>${e(application.description)}</p><div class="formgrid">${item('Citizen reference',application.residentId)}${item('Skills',application.skills)}${item('Experience',application.experience)}${item('Resume reference',application.attachment)}</div></section>`+
   form('job-review',application.id,select('Application status','status',applicationStates.filter(x=>x!=='Withdrawn'),application.status)+ownerSelect('Reviewer','owner',application.owner)+
   area('Update for the applicant','note'),submit('Save review')+cancel('jobs')),modules.jobs[2]);
 }
 if(job&&action==='view'&&(office||jobOpen(job)||job.status==='Closed')){
  const applied=self&&data.jobApplications.some(x=>x.residentId===demoResident&&x.jobId===job.id);
  const actions=`<div class="row">${write?button('Edit opportunity',route('jobs','edit',id),'edit'):''}${self&&!applied&&jobOpen(job)?button('Apply now',route('jobs','apply',id),'plus','primary'):''}${applied?button('My applications',route('jobs','applications'),'case'):''}</div>`;
  return frame(title(job.title,job.id,actions)+`<section class="card stack"><div>${pill(job.status)}</div><div class="formgrid">${item('Employer',job.employer)}${item('Employment type',job.type)}${item('Locality',job.locality)}${item('Deadline',format(job.deadline))}${item('Openings',String(job.vacancies))}${item('Pay or stipend',job.pay)}</div><p data-no-translation>${e(job.description)}</p><h2>Requirements</h2><p data-no-translation>${e(job.eligibility)}</p></section>`,modules.jobs[2]);
 }
 if(action==='applications'){
  const list=sift('job-applications',data.jobApplications.filter(x=>office||self&&x.residentId===demoResident));
  const pg=controls('job-applications',list,{capture:'Job applications',columns:['Reference','Opportunity','Status','Date'],serialize:x=>[x.id,x.title,x.status,x.date]});
  return frame(title(office?'Job applications':'My applications','Follow submissions and office updates.')+
   `<section class="card">${filterBar('job-applications',applicationStates)}${list.length?table(['Opportunity','Status','Latest update','Actions'],pg.slice.map(x=>[rowName(x),pill(x.status),native(x.note||'—'),write&&x.status!=='Withdrawn'?act('Review '+x.id,route('jobs','review',x.id),'edit'):self&&!['Placed','Closed','Withdrawn'].includes(x.status)?button('Withdraw',route('jobs','withdraw',x.id),'trash'):'—'])):empty('No applications yet.')}${pg.foot}</section>`+button('Back to job portal',route('jobs'),'briefcase'),modules.jobs[2]);
 }
 if(self&&action==='withdraw'&&application?.residentId===demoResident&&!['Placed','Closed','Withdrawn'].includes(application.status)){
  return frame(title('Withdraw application',application.title)+form('job-withdraw',id,check('Confirm withdrawal','confirmed'),submit('Withdraw application')+cancel('jobs')),modules.jobs[2]);
 }
 const list=sift('jobs',data.jobs.filter(j=>!j.archived&&(office||jobOpen(j)||j.status==='Closed')));
 const pg=controls('jobs',list,{capture:'Job opportunities',columns:['Title','Employer','Locality','Deadline','Status'],serialize:j=>[j.title,j.employer,j.locality,j.deadline,j.status]});
 return frame(title('Job portal','Find opportunities announced by the constituency office.',`<div class="row">${write?button('Announce opportunity',route('jobs','new'),'plus','primary'):''}${self||office?button(self?'My applications':'Review applications',route('jobs','applications'),'case'):''}</div>`)+
  `<section class="card">${filterBar('jobs',office?jobsStates:['Open','Closed'])}<div class="community-cards">${pg.slice.map(j=>`<article class="card"><div>${pill(j.status)}<h2 data-no-translation>${e(j.title)}</h2><p data-no-translation>${e(j.employer)} · ${e(j.locality)}</p></div><p>${e(j.type)} · ${format(j.deadline)}</p><div class="row">${button('View opportunity',route('jobs','view',j.id),'view')}${write?act('Edit '+j.id,route('jobs','edit',j.id),'edit'):''}</div></article>`).join('')||'<p>No opportunities match these filters.</p>'}</div>${pg.foot}</section>`,modules.jobs[2]);
}
function saveJob(kind,id,f){
 if(kind==='job-save'){
  requireValue(editCommunity(),'This role cannot publish opportunities.');
  const old=rowOf('jobs',id),r={...old,id:id||uid('JOB'),...fields(f,['title','employer','type','locality','deadline','pay','status','description','eligibility']),vacancies:Number(f.get('vacancies')),date:old?.date||today()};
  requireValue(r.title&&r.employer&&r.description&&r.eligibility&&jobsStates.includes(r.status)&&masterOptions('employment',old?.type).includes(r.type)&&Number.isInteger(r.vacancies)&&r.vacancies>0&&r.vacancies<=5000,'Complete the opportunity fields.');
  requireValue(r.status!=='Open'||r.deadline>=today(),'An open opportunity needs a current application deadline.');
  if(old)data.jobs[data.jobs.indexOf(old)]=r;else data.jobs.unshift(r);
  audit('Job opportunity saved',r.id);
  return finish('jobs','view',r.id,'Opportunity saved.');
 }
 if(kind==='job-apply'){
  const j=rowOf('jobs',id);
  requireValue(citizenService()&&j&&jobOpen(j),'This opportunity is unavailable for application.');
  requireValue(!data.jobApplications.some(x=>x.jobId===id&&x.residentId===demoResident),'An application already exists for this opportunity.');
  const x={id:uid('APP'),jobId:id,residentId:demoResident,title:j.title,locality:j.locality,status:'Received',date:today(),...fields(f,['skills','experience','description']),attachment:attachment(f)};
  requireValue(x.skills&&x.experience&&x.description&&f.has('consent'),'Complete the application and confirm consent.');
  data.jobApplications.unshift(x);
  return finish('jobs','applications','','Application submitted.');
 }
 const x=rowOf('jobApplications',id);
 requireValue(x,'The application is unavailable.');
 if(kind==='job-withdraw'){
  requireValue(citizenService()&&x.residentId===demoResident&&f.has('confirmed')&&!['Placed','Closed','Withdrawn'].includes(x.status),'This application cannot be withdrawn.');
  x.status='Withdrawn';
 }else{
  const status=str(f,'status'),owner=str(f,'owner'),note=str(f,'note');
  requireValue(editCommunity()&&x.status!=='Withdrawn'&&status!=='Withdrawn'&&applicationStates.includes(status)&&ownerIsValid(owner,x.owner)&&note,'Choose a reviewer, status and update.');
  if(status==='Placed'){
   const job=rowOf('jobs',x.jobId),filled=data.jobApplications.filter(a=>a.id!==x.id&&a.jobId===x.jobId&&a.status==='Placed').length;
   requireValue(job&&filled<job.vacancies,'All openings for this opportunity are already filled.');
  }
  Object.assign(x,{status,owner,note});
  audit('Job application updated',x.id);
 }
 return finish('jobs','applications','','Application status saved.');
}
function workProfilePage(action,id){
 const office=officeServices(),self=citizenService();
 const r=data.workProfiles.find(x=>x.residentId===(self?demoResident:id));
 if((office||self)&&['edit','new'].includes(action)){
  return frame(title(r?'Edit work profile':'Add work profile')+form('work-save',r?.residentId||'',
   (office?textField('Citizen reference','residentId',r?.residentId||id,{extra:'placeholder="RES-000001"'}):'')+
   select('Work situation','kind',masterOptions('workSituations',r?.kind),r?.kind||masterOptions('workSituations')[0])+textField('Occupation or role','title',r?.title)+
   textField('Business or employer (optional)','business',r?.business,{required:false})+select('Industry or trade (optional)','sector',['Not provided',...masterOptions('industries',r?.sector)],r?.sector||'Not provided',false)+
   textField('Experience or qualification','experience',r?.experience)+area('Skills and services','skills',r?.skills)+`<fieldset class="wide"><legend>Skills from the master register</legend><div class="formgrid">${[...new Set([...masterOptions('skills'),...(r?.skillTags||[])])].map(x=>check(x,'skill',r?.skillTags?.includes(x),x)).join('')}</div></fieldset>`+
   check('Interested in job opportunities','seeking',r?.seeking)+check('Consent to keep this information for office service support','consent',r?.consent),
   submit('Save work profile')+cancel('work-profile')),'Update only information the resident has agreed to share. Work profiles can prefill job applications.');
 }
 if(r&&(self||office&&action==='view'))return frame(title('Work and business profile',self?'My profile':r.residentId,button('Edit work profile',route('work-profile','edit',r.residentId),'edit','primary'))+
  `<section class="card stack"><div class="formgrid">${item('Work situation',r.kind)}${item('Occupation or role',r.title)}${item('Business or employer',r.business)}${item('Industry or trade',r.sector)}${item('Experience or qualification',r.experience)}</div><h2>Skills and services</h2><p data-no-translation>${e(r.skills)}</p>${r.skillTags?.length?item('Skills from the master register',r.skillTags.join(', ')):''}</section>`,modules['work-profile'][2]);
 const list=office?sift('work-profile',data.workProfiles):[];
 const pg=controls('work-profile',list,{capture:'Work profile register',columns:['Reference','Work situation','Locality','Date'],serialize:x=>[x.residentId,x.kind,x.locality,x.date]});
 return frame(title('Work and business profiles','Manage optional occupation, skills and business information.',
  (office||self)?button('Add work profile',route('work-profile','new'),'plus','primary'):'')+
  (office?`<section class="card">${filterBar('work-profile',[])}${list.length?table(['Citizen reference','Occupation or role','Work situation','Actions'],pg.slice.map(x=>[native(x.residentId),native(x.title),e(x.kind),act('View '+x.residentId,route('work-profile','view',x.residentId),'view')+act('Edit '+x.residentId,route('work-profile','edit',x.residentId),'edit')])):empty('No work profiles match these filters.')}${pg.foot}</section>`:empty('Your work profile is optional. Add it to reuse your skills when applying for an opportunity.')),modules['work-profile'][2]);
}
function saveWorkProfile(id,f){
 const office=officeServices(),key=office?str(f,'residentId').toUpperCase():demoResident;
 requireValue(office||citizenService(),'This role cannot edit work profiles.');
 const p=getPerson(key);
 requireValue(p&&!p.archived&&(!id||id===p.id),'Select a valid citizen from this workspace.');
 const old=data.workProfiles.find(x=>x.residentId===p.id);
 const dataRow={id:'WORK-'+p.id,residentId:p.id,locality:p.locality,date:today(),...fields(f,['kind','title','business','sector','experience','skills']),skillTags:f.getAll('skill').filter(x=>(masterOptions('skills').includes(x)||old?.skillTags?.includes(x))),seeking:f.has('seeking'),consent:f.has('consent')};
 requireValue(masterOptions('workSituations',old?.kind).includes(dataRow.kind)&&(['Not provided',...masterOptions('industries',old?.sector)].includes(dataRow.sector))&&dataRow.title&&dataRow.experience&&dataRow.skills&&dataRow.consent,'Complete the work profile and confirm consent.');
 if(old)data.workProfiles[data.workProfiles.indexOf(old)]=dataRow;else data.workProfiles.unshift(dataRow);
 audit('Work profile saved',p.id);
 return finish('work-profile','view',p.id,'Work profile saved.');
}
const masterNames={
 caseCategories:'Case categories',departments:'Departments',intake:'Intake channels',
 employment:'Employment types',industries:'Industries and trades',skills:'Skills',
 taskTypes:'Task types',programmeCategories:'Programme categories',workSituations:'Work situations',contactChannels:'Donor contact channels'
};
const masterDefaults={
 caseCategories:categories,departments:['Municipal Engineering','Water Supply','Electricity liaison','Welfare desk','Constituency office','Public Health'],
 intake:['Citizen app','Web portal','Walk-in','Helpdesk phone','Field referral'],
 employment:types,workSituations:workKinds,contactChannels:['In-app','Phone','SMS','Email'],industries:['Agriculture','Construction','Education','Food and hospitality','Healthcare','Retail','Technology','Transport','Other'],
 skills:['Bookkeeping','Customer support','Driving','Electrical maintenance','Office coordination','Retail operations','Software','Translation'],
 taskTypes:['Service follow-up','Verification','Office review','Field inspection','Event preparation'],
 programmeCategories:['Community outreach','Health camp','Training','Welfare awareness','Civic consultation']
};
function masterRows(key){
 const saved=data.officeMasters?.[key]||[];
 const seeded=(masterDefaults[key]||[]).map((title,i)=>({id:key+'-'+i,title,status:'Active',seed:true}));
 return [...seeded.map(x=>saved.find(y=>y.id===x.id)||x),...saved.filter(x=>!seeded.some(y=>y.id===x.id))];
}
function masterOptions(key,existing=''){
 const list=masterRows(key).filter(x=>x.status==='Active').map(x=>x.title);
 return existing&&!list.includes(existing)?[...list,existing]:list;
}
function masterPage(action,id){
 if(mode!=='office'||loginRole!=='supervisor')return frame(title('Master registers')+empty('Only the Office Supervisor can manage master values.'),modules.masters[2]);
 const f=filters.masters||{};
 const key=action==='new'&&Object.hasOwn(masterNames,id)?id:id&&Object.keys(masterNames).find(k=>masterRows(k).some(x=>x.id===id));
 const active=key||(Object.hasOwn(masterNames,f.kind)?f.kind:'caseCategories');
 const r=masterRows(active).find(x=>x.id===id);
 if(action==='view'&&r)return frame(title(r.title,masterNames[active],button('Edit master value',route('masters','edit',r.id),'edit'))+
  `<section class="card stack"><div>${pill(r.status)}</div><div data-no-translation>${e(r.description||'—')}</div></section>`+cancel('masters'),modules.masters[2]);
 if(action==='new'||action==='edit'&&r)return frame(title(r?'Edit master value':'Add master value',masterNames[active])+form('master-save',r?.id||'',
  `<input type="hidden" name="kind" value="${e(active)}">`+
  textField('Display label','title',r?.title,{wide:true,extra:'maxlength="100"'+(r?' readonly':'')})+
  select('Status','status',['Active','Inactive'],r?.status||'Active')+area('Internal note','description',r?.description,false),submit('Save master value')+cancel('masters')),
  'Deactivate a value to remove it from new selections. Existing records retain the value they already use.');
 const list=sift('masters',masterRows(active));
 const pg=controls('masters',list);
 return frame(title('Master registers','Manage the options used across the Office and Citizen apps.',button('Add master value',route('masters','new',active),'plus','primary'))+
  `<section class="card"><div class="report-controls">${filterInput('masters','kind','Choose master register',Object.entries(masterNames),active)}${filterInput('masters','status','All statuses',['Active','Inactive'],f.status)}<input data-filter="masters" data-field="q" aria-label="Search" placeholder="Search" value="${e(f.q||'')}"></div>
  ${table(['Display label','Status','Actions'],pg.slice.map(x=>[native(x.title),pill(x.status),act('View '+x.title,route('masters','view',x.id),'view')+act('Edit '+x.title,route('masters','edit',x.id),'edit')]))}${pg.foot}</section>`,modules.masters[2]);
}
function saveMaster(id,f){
 requireValue(mode==='office'&&loginRole==='supervisor','Only the Office Supervisor can manage master values.');
 const key=str(f,'kind');requireValue(Object.hasOwn(masterNames,key),'Select a master register.');
 filters.masters={...filters.masters,kind:key};
 const rows=masterRows(key),old=rows.find(x=>x.id===id),title=old?.title||str(f,'title'),status=str(f,'status');
 requireValue(title&&['Active','Inactive'].includes(status)&&!rows.some(x=>x.id!==id&&x.title.toLowerCase()===title.toLowerCase()),'Enter a unique master value and status.');
 const next={id:id||uid('MASTER'),title,status,description:str(f,'description')};
 data.officeMasters[key]=[...(data.officeMasters[key]||[]).filter(x=>x.id!==next.id),next];
 audit('Master value saved',masterNames[key]+' · '+title);
 return finish('masters','','','Master value saved.');
}

render();
loadHelpData();
if(mode==='workspaces')loadWorkspaceDirectory();
else if(currentWorkspace&&app)loadPrivate().then(()=>{if(privateMeta?.role==='owner')updateMembers().catch(()=>{});});

function showOcrInstructions(){
 throw Error('Run node serve.mjs and open the local address to scan an electoral roll.');
}

result = {};
ready = true;
return result;
};
})();
portableModules['ui.js']();
})();
