export const apps = {
 command:{name:'Representative Command Centre',type:'Leadership web',icon:'chart',description:'Review service performance, development works, welfare outcomes and escalations.',nav:['home','cases','assistance','projects','work-updates','programmes','geography','population','notifications','impact','reports','roadmap','assistant']},
 office:{name:'Constituency Office Portal',type:'Operations web',icon:'office',description:'Manage cases, records, source feeds, office work and public communications.',nav:['home','cases','assistance','imports','geography','population','people','households','directory','projects','work-updates','programmes','schemes','appointments','tasks','documents','outreach','delivery','notifications','blood','jobs','work-profile','organisation','staff','masters','impact','reports','access','assistant']},
 field:{name:'Field Coordinator App',type:'Staff mobile',icon:'pin',description:'Work through assigned visits, record evidence and send updates to the office.',nav:['home','tasks','cases','visits','projects','work-updates','geography','reports'],mobile:true},
 citizen:{name:'Citizen App',type:'Resident mobile',icon:'people',description:'Raise a request, follow its progress, book an appointment and find local services.',nav:['home','cases','appointments','programmes','services','work-updates','projects','households','notifications','blood','jobs','work-profile','reports'],mobile:true},
 public:{name:'Public Website',type:'Public web',icon:'globe',description:'Find public notices, welfare schemes, local works and access constituent services.',nav:['home','cases','projects','work-updates','programmes','services','jobs','notifications','reports','contact']},
 admin:{name:'Platform Administration',type:'Platform web',icon:'shield',description:'Review tenant settings, role scopes, connector status and the demo audit trail.',nav:['home','tenants','mla','access','imports','audit','reports']}
};
export const modules = {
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
export const localities=['Town Centre','Riverside','Market Quarter','Hill View','Temple Road','Old Ferry','School Quarter','Lakeside','Palm Grove','Sankhali East','Garden Colony','Ward Bazaar','Station Road','Industrial Link','North Bank','Ponda Road','Canal View','Sports Grounds','Forest Edge','College Heights','Lower Riverside','Heritage Lane','Bridge Quarter','South Bank','Green Meadows','New Settlement','Community Grounds','Bicholim Link','Waterworks','Sunset Ridge'].map((name,i)=>'Ward '+String(i+1).padStart(2,'0')+' · '+name);
export const categories=['Roads & drainage','Water supply','Street lighting','Welfare assistance','General enquiry','Public health'];
export const channels=['Email','SMS','WhatsApp'];
export const sources={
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
export const statuses={
 projects:['Planned','In progress','Verification','Completed'],programmes:['Draft','Scheduled','Open','Completed'],schemes:['Draft','Published','Archived'],directory:['Active','Pending verification','Inactive','Deceased'],appointments:['Requested','Confirmed','Rescheduled','Completed','Cancelled'],tasks:['Assigned','In progress','Completed'],visits:['Scheduled','Submitted','Verified'],documents:['Draft','Filed','Issued'],tenants:['Enabled','Limited','Disabled'],access:['Enabled','Limited','Disabled']
};
export const labels={projects:'work',programmes:'programme',schemes:'scheme',directory:'record',appointments:'appointment',tasks:'task',visits:'visit',documents:'document',tenants:'workspace',access:'role grant'};
export const owners={projects:'Owning department',programmes:'Programme area',schemes:'Service category',directory:'Record type',appointments:'Meeting or department',tasks:'Assigned to',visits:'Assigned to',documents:'Owner',tenants:'Team type',access:'Workspace'};
const rows=Object.fromEntries(Object.entries(fixtures).map(([key,values])=>[key,values.map(([title,owner,status,description,notes],i)=>({id:key.slice(0,3).toUpperCase()+'-'+String(101+i),title,owner,status,locality:localities[i%4],description:key==='projects'?notes:description,progress:key==='projects'?status:0, ...(key==='projects'?{status:description}:{}),date:'2026-12-'+String(27+i%4),actor:i===0?'citizen':'staff'}))]));
export const seed={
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
