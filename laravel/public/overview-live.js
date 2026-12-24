(()=>{
const toolbar=document.querySelector('.overview-farm-toolbar');if(!toolbar)return;
const status=document.getElementById('overview-live-status'),toggle=document.getElementById('overview-live-toggle');let paused=false,busy=false,timer=null,delay=5000;
function schedule(){clearTimeout(timer);timer=setTimeout(refresh,delay);}
async function refresh(){
 if(paused||document.hidden||busy){schedule();return;}
 const current=document.querySelector('.smart-overview');if(!current)return;
 if(current.contains(document.activeElement)){status.textContent='Refresh waits while you use dashboard controls';schedule();return;}
 busy=true;const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000);
 try{const query=new URLSearchParams();if(current.dataset.farmId)query.set('farm_id',current.dataset.farmId);const response=await fetch('/overview/live?'+query,{headers:{Accept:'text/html','X-Requested-With':'XMLHttpRequest'},cache:'no-store',signal:controller.signal});if(response.status===401||response.redirected){paused=true;status.textContent='Session ended. Reload and sign in again.';return;}if(!response.ok)throw Error();const doc=new DOMParser().parseFromString(await response.text(),'text/html'),replacement=doc.querySelector('.smart-overview');if(!replacement)throw Error();const expanded=[...current.querySelectorAll('details')].map(d=>d.open);window.destroyDashboardCharts?.();current.replaceWith(replacement);replacement.querySelectorAll('details').forEach((d,i)=>d.open=expanded[i]||false);window.initDashboardCharts?.();window.initWeatherPanels?.();delay=5000;status.textContent='Updated '+new Date().toLocaleTimeString()+' · refresh every 5s';toolbar.classList.remove('live-offline');
 }catch{delay=Math.min(delay*2,60000);status.textContent='Connection interrupted. Showing previous data; retrying.';toolbar.classList.add('live-offline');}
 finally{clearTimeout(timeout);busy=false;schedule();}
}
toggle.addEventListener('click',()=>{paused=!paused;toggle.setAttribute('aria-pressed',String(!paused));toggle.textContent=paused?'Resume refresh':'Pause refresh';status.textContent=paused?'Automatic refresh paused':'Resuming updates...';if(!paused){delay=5000;refresh();}});
document.addEventListener('visibilitychange',()=>{if(!document.hidden&&!paused){delay=5000;refresh();}});schedule();
})();
