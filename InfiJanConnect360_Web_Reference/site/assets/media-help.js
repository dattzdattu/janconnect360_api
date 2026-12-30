export const faqApps=['command','office','field','citizen','public','admin'];
export const faqCategories=['Getting started','Account and access','Citizen services','Reports','Troubleshooting'];
export const initialFaqs=[
 {id:'FAQ-001',question:'How do I open a sample workspace?',answer:'Choose Use sample sign-in, then select your role and constituency. Use the same browser and constituency to follow records across the demo applications.',category:'Getting started',apps:['command','office','field','citizen','admin'],language:'en',status:'Published'},
 {id:'FAQ-002',question:'How do I track a request?',answer:'Open Requests, enter your request reference and select the matching record. The timeline shows acknowledgements and updates from the office.',category:'Citizen services',apps:['citizen','public','office','field'],language:'en',status:'Published'},
 {id:'FAQ-003',question:'Who can view records from my office?',answer:'Private workspaces check membership and role permissions on each request. Ask your office workspace owner to grant the appropriate role.',category:'Account and access',apps:['command','office','admin'],language:'en',status:'Published'},
 {id:'FAQ-004',question:'Where can I find programme photos and outcomes?',answer:'Open Programmes and choose a completed programme. Published recaps display attendance, outcomes and any supporting media.',category:'Citizen services',apps:['citizen','public','office','command'],language:'en',status:'Published'}
];
export const mlaSteps=['Office and geography','Owner and team','Services and languages','Review and create'];
export const supportedModules=['Citizen records','Requests','Scheme assistance','Development works','Programmes','Notifications','Reports'];
export const teamPresets=['Representative','Case officer','Data steward'];
export const languageKeys=['en','hi','mr','kok','kn','tcy'];
export function youtubeId(value){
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
