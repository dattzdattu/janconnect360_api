import {seed, localities, categories, statuses} from './data.js';

export const number=(value)=>new Intl.NumberFormat('en-IN').format(value);
export const totalPopulation=150000;
export const briefingDate='2026-12-26';
const date=(n)=>new Date(Date.UTC(2024,0,1+n%1091)).toISOString().slice(0,10);
const recent=(n)=>date(1090-n%1091);
const wardFor=(i)=>localities[(i*13+Math.floor(i/30))%localities.length];
export const wards=localities.map((name,i)=>{
 const spread=160+((i%15)*28);
 const population=5000+(i<15?-spread:spread);
 const households=population/4;
 const electors=Math.round(population*(.712+(i%8)*.011));
 return {id:'W-'+String(i+1).padStart(2,'0'),name,zone:['North','Central','South'][Math.floor(i/10)],population,households,electors,parts:4};
});
export const pollingParts=wards.flatMap((w,i)=>Array.from({length:w.parts},(_,j)=>({
 id:'PART-'+String(i*4+j+1).padStart(3,'0'),ward:w.name,
 title:['Community Hall','Primary School','Ward Service Centre','Public Library'][j],
 electors:Math.floor(w.electors/4)+(j<w.electors%4?1:0),revision:'Demo roll · Dec 2026'
})));
export const totalHouseholds=wards.reduce((sum,w)=>sum+w.households,0);
export const totalElectors=wards.reduce((sum,w)=>sum+w.electors,0);
const prefixes=[0,...wards.map(w=>w.population)].reduce((a,n,i)=>(a.push(n+(a[i-1]||0)),a),[]);
export function residents(locality='',query=''){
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
export function resident(i){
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
export const baseline=demo;

export function openDemo(saved,legacy){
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
export function changesOnly(data){
 return Object.fromEntries(Object.entries(data).flatMap(([key,value])=>{
  if(Array.isArray(value)){const changed=value.filter(x=>reference.get(key)?.get(identity(x))!==JSON.stringify(x));return changed.length?[[key,changed]]:[];}
  return JSON.stringify(value)!==reference.get(key)?[[key,value]]:[];
 }));
}
