import {localities} from './data.js';
import {resident,residents,wards} from './constituency.js';

export const relationships=['Household reference member','Partner / spouse','Child','Parent / guardian','Sibling','Grandparent','Other relative','Other household member'];
const people=['RES-000001','RES-000002','RES-000003','RES-000004'];
export const demoResident=people[0];
function sampleConnections(m){
 if(m.length!==4)return [];
 const ids=m.map(x=>x.residentId);
 return [[0,1,'Partner / spouse','Partner / spouse'],[0,2,'Parent','Child'],[1,2,'Parent','Child'],[0,3,'Parent','Child'],[2,3,'Sibling','Sibling']].map(([a,b,relation,inverse])=>({from:ids[a],to:ids[b],relation,inverse,status:'Verified',date:'2026-11-20'}));
}
export const initialHouseholds=[
 {id:'H-01-0001',title:'Town Centre household 0001',locality:localities[0],landmark:'Town Centre service lane',serviceNote:'Demo household verified at a service appointment.',status:'Verified',members:people.map((residentId,i)=>({residentId,relation:relationships[i?i===1?1:2:0],status:'Verified',consent:true,date:'2026-11-20'}))},
 {id:'H-02-0001',title:'Riverside household 0001',locality:localities[1],landmark:'Riverside community hall',serviceNote:'Sample family association under review.',status:'Needs review',members:[]}
];
export const initialNotices=[
 {id:'OFF-301',title:'Janata Darbar and constituency helpdesk',issuer:'MLA Office',category:'Office hours',status:'Published',language:'en',audience:'All wards',start:'2026-12-20',time:'09:00',repeat:'Weekly',end:'',message:'The office helpdesk takes service requests and documents for Janata Darbar. Use Appointments to request a slot.',variants:{hi:{title:'जनता दरबार और क्षेत्र सहायता केंद्र',message:'कार्यालय सहायता केंद्र अनुरोध और दस्तावेज़ स्वीकार करता है। समय लेने के लिए मुलाकातें खोलें।'},mr:{title:'जनता दरबार आणि मतदारसंघ मदत केंद्र',message:'मदत केंद्र विनंत्या आणि कागदपत्रे स्वीकारते. वेळ घेण्यासाठी भेटी उघडा.'},kok:{title:'जनता दरबार आनी मतदारसंघ मदत केंद्र',message:'मदत केंद्र विनंत्यो आनी कागदपत्रां घेता. वेळ मेळोवपाक भेटी उगडात.'},kn:{title:'ಜನತಾ ದರ್ಬಾರ್ ಮತ್ತು ಕ್ಷೇತ್ರ ಸಹಾಯ ಕೇಂದ್ರ',message:'ಸಹಾಯ ಕೇಂದ್ರ ವಿನಂತಿ ಮತ್ತು ದಾಖಲೆಗಳನ್ನು ಸ್ವೀಕರಿಸುತ್ತದೆ. ಸಮಯ ಕಾಯ್ದಿರಿಸಲು ನೇಮಕಾತಿ ತೆರೆಯಿರಿ.'},tcy:{title:'ಜನತಾ ದರ್ಬಾರ್ ಬೊಕ್ಕ ಕ್ಷೇತ್ರ ಸಹಾಯ ಕೇಂದ್ರ',message:'ಸಹಾಯ ಕೇಂದ್ರ ಮನವಿ ಬೊಕ್ಕ ದಾಖಲೆ ತಗೊನುಂಡು. ಸಮಯ ಬುಕ್ ಮಲ್ಪರೆ ಭೇಟಿಲು ತಿರಪುಲೆ.'}}},
 {id:'OFF-302',title:'Riverside water supply inspection',issuer:'Councillor Office',category:'Civic services',status:'Published',language:'en',audience:localities[1],start:'2026-12-24',time:'09:00',repeat:'Once',end:'',message:'The ward team will check water distribution near the Riverside service lane. You can report a related issue through Requests.'},
 {id:'OFF-303',title:'Senior assistance document clinic',issuer:'Councillor Office',category:'Welfare',status:'Published',language:'en',audience:'All wards',start:'2026-12-25',time:'09:00',repeat:'Monthly',end:'',message:'Visit the service desk for guidance on senior assistance forms and supporting documents.'},
 {id:'OFF-304',title:'Community hall noticeboard maintenance',issuer:'MLA Office',category:'Public works',status:'Scheduled',language:'en',audience:'All wards',start:'2027-01-05',time:'10:00',repeat:'Once',end:'',message:'Updates for the community hall will be posted on the public website.'}
];
export function layerCivic(data){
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
export function modelHousehold(id){
 const m=id?.match(/^H-(\d{2})-(\d{4})$/);
 if(!m)return null;
 const w=wards[Number(m[1])-1],index=Number(m[2]);
 if(!w||index<1||index>w.households)return null;
 const members=residents(w.name,id).map((n,i)=>({residentId:resident(n).id,relation:relationships[i<2?i:2],status:'Verified',consent:true,date:'2026-11-20'}));
 return {id,title:'Family household '+m[2]+' · '+w.name.split(' · ')[1],locality:w.name,landmark:w.name.split(' · ')[1]+' service lane',serviceNote:'Fictional family and verified memberships for the walkthrough.',status:'Verified',members,connections:sampleConnections(members)};
}
export function normalResident(id){
 const m=id?.trim().toUpperCase().match(/^(?:RES[- ]*)?(\d{1,6})$/);
 return m?resident(Number(m[1])):null;
}
export function latestOccurrence(r,at=new Date()){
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
export function noticeFeed(data,{publicOnly=false,at=new Date(),ward}={}){
 const scope=ward||data.notificationProfile.ward;
 return data.officeNotices.flatMap(r=>{
  if(r.audience!=='All wards'&&(publicOnly&&!ward||r.audience!==scope))return [];
  if(!publicOnly&&(!data.notificationProfile.issuers.includes(r.issuer)||(data.notificationProfile.categories.length&&!data.notificationProfile.categories.includes(r.category))))return [];
  const event=latestOccurrence(r,at);
  return event?[{...r,event,key:r.id+'@'+event}]:[];
 }).sort((a,b)=>b.event.localeCompare(a.event));
}
export function noticeCopy(notice,lang){
 return notice.variants?.[lang]||{title:notice.title,message:notice.message};
}
