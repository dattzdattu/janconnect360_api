export const demoStaff=[
 {id:'Office Manager',name:'Anjali Desai',role:'Office Manager'},
 {id:'Case Officer',name:'Siddharth Naik',role:'Case Officer'},
 {id:'Field Coordinator',name:'Neel Gaonkar',role:'Field Coordinator'},
 {id:'Data Steward',name:'Kavita Sawant',role:'Data Steward'},
 {id:'Scheme navigator',name:'Nisha Prabhu',role:'Scheme navigator'},
 {id:'Programme Officer',name:'Rohan Fernandes',role:'Programme Officer'},
 {id:'Ward service desk',name:'Maya Pereira',role:'Ward service desk'}
];
export const donorGroups=['A+','A−','B+','B−','AB+','AB−','O+','O−','Not sure'];
export const aidStates=['New','Assigned','Coordinating','Referred','Closed'];
export const jobsStates=['Draft','Open','Closed','Archived'];
export const applicationStates=['Received','Under review','Shortlisted','Interview','Placed','Closed','Withdrawn'];
export const workKinds=['Employed','Self-employed','Business owner','Freelance','Student','Seeking work','Retired','Other'];
export const types=['Full-time','Part-time','Apprenticeship','Internship','Contract','Training'];
const samples=[
 ['Front desk assistant','Goa Community Skills Centre','Full-time','Office coordination, telephone enquiries and basic record keeping.','Working knowledge of spreadsheets and local languages.','2027-03-01'],
 ['Electrical technician apprentice','Riverside Services Cooperative','Apprenticeship','Join a supervised maintenance team for local building and facility work.','Interest in electrical maintenance or related vocational training.','2027-02-15'],
 ['Bookkeeping trainee','Sankhali Enterprise Desk','Internship','Interest in invoice filing, reconciliations and practical bookkeeping.','Basic numerical and computer skills.','2027-02-20']
];
export function layerCommunity(d,{privateSpace=false}={}){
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
