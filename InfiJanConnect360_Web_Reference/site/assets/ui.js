import {demoStaff,donorGroups,aidStates,jobsStates,applicationStates,workKinds,types,layerCommunity} from './community.js';
import {taskMarkup,editorActions} from './task-editor.js';
import {faqApps,faqCategories,initialFaqs,mlaSteps,supportedModules,youtubeId} from './media-help.js';
import {genders,bloodGroups,idStatus,familyRelations,maskEpic,maskAadhaar,completedAge,ageBand,profileFields,fitPhoto} from './citizen-profile.js';
import {demoWorkspaces,demoCitizen,personRef,layerOps,stages,schemeTypes,teamTypes,levels,teamRoles,serviceMetrics,publicProjectView} from './operations.js';
import {currentWorkspace,signInPath,roleMap,workspaceApi} from './private-workspace.js';
import {languages,currentLanguage,setLanguage,tr,languageControl,applyLanguage} from './language.js';
import {roles,demos,signedInRole,beginRole,endRole} from './access.js';
import {layerCivic,relationships,noticeFeed,noticeCopy,modelHousehold,demoResident,normalResident} from './civic.js';
import {wards, pollingParts, totalPopulation, totalHouseholds, totalElectors, number, briefingDate, resident, residents, openDemo, changesOnly} from './constituency.js';
import {reportSets, reportFor, pdfFile, csvFile} from './outputs.js';
import {apps,modules,localities,categories,channels,sources,seed,statuses,labels,owners} from './data.js';
import {readBatch} from './import.js';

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
 if(realAdmin&&!platformAccess?.allowed){appEl.innerHTML=renderPlatformAccess();applyLanguage(appEl);return;}
 if(mobileLogin()){appEl.innerHTML=mobileSignIn();applyLanguage(appEl);return;}
 if(mode==='workspaces'){appEl.innerHTML=workspacePage();applyLanguage(appEl);return;}
 if(mode==='login'){appEl.innerHTML=loginPage();applyLanguage(appEl);document.title=tr('Sign in')+' · InfiJanConnect360';return;}
 if(!app){appEl.innerHTML=hub();applyLanguage(appEl);return;}
 if(currentWorkspace&&!privateMeta){
  appEl.innerHTML=`<main class="hub stack">${brand()}${title('Private constituency workspace')}${privateError?empty(privateError):'<p>Loading workspace…</p>'}${button('Open workspace directory','https://infijanconnect360-demo.yatinkanekar.chatgpt.site/workspaces/','office')}${info('Use a signed-in account with membership in the selected constituency.')}</main>`;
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
 appEl.innerHTML=shell(m,body);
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
  if(kind==='roll-scan')return await scanRoll(f,formEl);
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
 if(action==='scan'||!rollDraft)return frame(title('Scan electoral roll PDF','Read the cover, polling part and voter-card layout in this browser.')+
  form('roll-scan','',
   `<fieldset class="wide"><legend>Scanned or text-based electoral PDF</legend><div class="formgrid">${file('Electoral roll PDF','.pdf,application/pdf')}${textField('From page','from','1',{type:'number',extra:'min="1" max="1000"'})}${textField('Through page (optional)','to','',{type:'number',required:false,extra:'min="1" max="1000"'})}
   <div class="wide row">${button('Synthetic sample PDF','/assets/Synthetic_Electoral_Roll_Sample.pdf','download')}</div></div></fieldset>
   <div class="wide" data-roll-progress hidden><label>OCR progress<progress class="ocrProgress" value="0" max="1"></progress></label><p role="status"></p></div>`,
   submit('Start local OCR','view')+'<button class="btn" type="submit" name="sourceMode" value="sample">Scan synthetic sample</button>'+cancel('imports'))+
  `<section class="card"><h2>Review before saving</h2><p>English OCR recognises constituency and part headers, card references, names, relation fields, house number, age and gender where legible. Scanned records can contain errors. The batch history saves the verified constituency and part summary only. Photos and personal fields stay in the current tab.</p></section>`,
  'Select a PDF up to 30 MB and scan up to 45 pages per batch. The first scan loads local OCR assets. A 29-page scanned roll can take several minutes. Leave the tab open during extraction.');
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
async function scanRoll(f,formEl){
 let src=f.get('attachment');
 if(str(f,'sourceMode')==='sample'){
  const response=await fetch('/assets/Synthetic_Electoral_Roll_Sample.pdf');
  requireValue(response.ok,'The synthetic sample could not be loaded.');
  src=new File([await response.blob()],'Synthetic_Electoral_Roll_Sample.pdf',{type:'application/pdf'});
 }

 requireValue(src?.size,'Select an electoral roll PDF.');
 const progress=formEl.querySelector('[data-roll-progress]');
 progress.hidden=false;
 const meter=progress.querySelector('progress'), message=progress.querySelector('p');
 message.textContent='Preparing the local scan…';
 const {readElectoralRoll}=await import('./roll-reader.js');
 const onProgress=(current,total,page,label)=>{
  meter.max=total;meter.value=current-1;message.textContent=label+' · PDF page '+page+' ('+current+' of '+total+')';
 };
 const draft=await readElectoralRoll(src,{from:Number(str(f,'from')||1),to:Number(str(f,'to')||0),onProgress});
 if(location.hash!==route('imports','scan'))return;
 rollDraft=draft;
 rollShowFields=false;
 delete filters['roll-preview'];
 toast='Local scan complete. Review the fields and verified total.';
 if(location.hash===route('imports','scan'))go('imports','scan-review','',toast);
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
