(()=>{
'use strict';
const element=document.getElementById('field-records-table');if(!element)return;
const status=document.getElementById('field-records-status'),reload=document.getElementById('field-records-reload'),filters=document.getElementById('field-records-filters'),download=document.getElementById('field-records-export');
if(!window.DataTable){status.textContent='The records table could not load. Download the CSV or reload the page.';reload.disabled=true;filters.addEventListener('submit',e=>e.preventDefault());return;}
const applied={farm_id:'',kind:'',from:'',to:''};let table;
function exportLink(){const url=new URL(download.dataset.baseUrl,location.href);for(const [key,value] of Object.entries(applied))if(value)url.searchParams.set(key,value);const search=table?.search();if(search)url.searchParams.set('q',search);download.href=url.toString();}
const format=value=>Number(value).toLocaleString(undefined,{maximumFractionDigits:3});
DataTable.ext.errMode='none';table=new DataTable(element,{
 serverSide:true,processing:true,searchDelay:350,pageLength:25,lengthMenu:[10,25,50,100],scrollX:true,autoWidth:false,order:[[0,'desc']],
 ajax:{url:element.dataset.url,data:data=>Object.assign(data,applied),dataSrc:data=>{
  document.getElementById('field-records-count').textContent=format(data.totals.records);document.getElementById('field-records-harvest').textContent=format(data.totals.harvest_kg);document.getElementById('field-records-fertilizer').textContent=format(data.totals.fertilizer_kg);return data.data;
 },error:xhr=>{let message='Could not load farm records. Check your connection and try Refresh records.';if(xhr.status===422){const errors=xhr.responseJSON?.errors;message=errors?Object.values(errors).flat()[0]:'Check your date range and filters.';}else if(xhr.status===401)message='Please sign in again to view your farm records.';status.textContent=message;for(const id of ['field-records-count','field-records-harvest','field-records-fertilizer'])document.getElementById(id).textContent='-';}},
 columnDefs:[{targets:'_all',defaultContent:'-',render:DataTable.render.text()}],
 language:{emptyTable:'No harvest or fertilizer records yet. Add a farm record below.',zeroRecords:'No farm records match your filters.',search:'Search field records:',lengthMenu:'Show _MENU_ records',info:'_START_ to _END_ of _TOTAL_ farm records'}
});
table.on('draw',()=>{status.textContent='Showing your harvest and fertilizer records. Totals count each event once.';exportLink();});
filters.addEventListener('submit',event=>{event.preventDefault();const data=new FormData(filters),from=data.get('from'),to=data.get('to');if(from&&to&&to<from){status.textContent='To date must be on or after From date.';return;}for(const key of Object.keys(applied))applied[key]=String(data.get(key)||'');status.textContent='Applying farm record filters...';exportLink();table.ajax.reload();});
filters.addEventListener('reset',()=>{for(const key of Object.keys(applied))applied[key]='';table.search('');exportLink();status.textContent='Loading all your farm records...';table.ajax.reload();});
reload.addEventListener('click',()=>{status.textContent='Refreshing farm records...';table.ajax.reload(null,false);});exportLink();
})();
