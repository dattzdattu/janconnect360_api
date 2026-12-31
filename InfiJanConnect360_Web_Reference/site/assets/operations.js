import {wards,pollingParts,resident} from './constituency.js';
export const demoWorkspaces={
 sankhali:{id:'sankhali',name:'Sankhali Assembly Office',code:'GA-DEMO-17',district:'North Goa',assembly:'Sankhali (demo)',localBody:'Sankhali Municipal Council (demo)'},
 riverside:{id:'riverside',name:'Riverside Assembly Office',code:'GA-DEMO-29',district:'South Goa',assembly:'Riverside (fictional)',localBody:'Riverside Municipal Council (fictional)'}
};
export const stages=['Identified','Eligibility review','Documents pending','Ready to submit','Submitted','Sanctioned','Benefit received','Ineligible','Closed'];
export const schemeTypes={
 'Senior assistance':{band:['60+'],docs:'Age proof, residence proof, application and department acknowledgement'},
 'Student grant guidance':{band:['0–17','18–29'],docs:'Enrolment proof, residence proof, grant application'},
 'Disability service referral':{band:[],docs:'Applicable certificate, residence proof, referral acknowledgement'},
 'Livelihood support':{band:['18–29','30–44','45–59'],docs:'Occupation details, residence proof and programme application'}
};
export const teamTypes=['Constituency office','Candidate service team','Field unit','Party administrative desk'];
export const levels=['State','District','Assembly constituency','Local body','Ward','Booth'];
export const teamRoles=['Office supervisor','Case coordinator','Scheme navigator','Field coordinator','Party administrator','Booth support volunteer'];
const officeActor=['Office supervisor','Scheme navigator','Case coordinator','Field coordinator'];
export function personRef(input){
 const match=String(input||'').trim().toUpperCase().match(/^(?:RES[- ]*)?(\d{1,6})$/);
 return match?resident(Number(match[1])):null;
}
const partsByWard=Object.groupBy(pollingParts,p=>p.ward);
export function demoCitizen(r){
 const n=Number(r.id.slice(4));
 const options=partsByWard[r.locality]||[];
 return {...r,epic:r.age==='0–17'?'':'DEMO-'+String(n).padStart(7,'0'),aadhaarLast4:n%3?String((n*7919)%10000).padStart(4,'0'):'',identityStatus:n%4===0?'Document checked':'Not checked',
 bloodGroup:['Not recorded','O+','A+','B+','AB+'][n%5],anniversary:r.familySlot<2?String(2015+Math.floor((n-1)/4)%10)+'-11-'+String(1+Math.floor((n-1)/4)%24).padStart(2,'0'):'',
 address:'Demo dwelling '+r.household+', '+r.locality.split(' · ')[1],booth:options[(n-1)%options.length]?.id,contact:'Consent required',language:['English','Konkani','Marathi','Hindi','Kannada','Tulu'][n%6],owner:'Ward service desk',status:'Active'};
}
export function layerOps(d,{workspace='sankhali',privateSpace=false}={}){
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
export function serviceMetrics(d){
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

export function publicProjectView(r){
 const release=r.updates?.find(x=>x.publicMessage);
 if(release)return {...r,progress:release.progress,status:release.status,milestone:release.milestone};
 return r.publicBaseline?{...r,...r.publicBaseline}:r;
}
