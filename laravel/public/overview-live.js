(()=>{
const toolbar=document.querySelector('.overview-farm-toolbar');if(!toolbar)return;
const status=document.getElementById('overview-live-status'),toggle=document.getElementById('overview-live-toggle');const baseDelay=15000;let paused=false,busy=false,timer=null,delay=baseDelay;
function schedule(){clearTimeout(timer);if(!paused&&!document.hidden)timer=setTimeout(refresh,delay);}
async function refresh(){
 if(paused||document.hidden||busy){schedule();return;}
 const overview=document.querySelector('.smart-overview'),current=overview?.querySelector('.overview-live-readings');if(!current)return;
 busy=true;const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000);
 try{const query=new URLSearchParams();if(overview.dataset.farmId)query.set('farm_id',overview.dataset.farmId);const response=await fetch('/overview/live?'+query,{headers:{Accept:'text/html','X-Requested-With':'XMLHttpRequest'},cache:'no-store',signal:controller.signal});if(response.status===401||response.redirected){paused=true;toggle.textContent='Reload to sign in';toggle.disabled=true;status.textContent='Session ended. Reload and sign in again.';return;}if(!response.ok)throw Error();const doc=new DOMParser().parseFromString(await response.text(),'text/html'),replacement=doc.querySelector('.overview-live-readings');if(!replacement)throw Error();const wrapper=current.querySelector('.overflow-x-auto'),scroll=wrapper?.scrollLeft||0;current.replaceWith(replacement);const nextWrapper=replacement.querySelector('.overflow-x-auto');if(nextWrapper)nextWrapper.scrollLeft=scroll;delay=baseDelay;status.textContent='Sensors updated '+new Date().toLocaleTimeString()+' · every 15s';toolbar.classList.remove('live-offline');
 }catch{delay=Math.min(delay*2,120000);status.textContent='Connection slow. Showing previous readings; retrying less often.';toolbar.classList.add('live-offline');}
 finally{clearTimeout(timeout);busy=false;schedule();}
}
toggle.addEventListener('click',()=>{paused=!paused;toggle.setAttribute('aria-pressed',String(!paused));toggle.textContent=paused?'Resume refresh':'Pause refresh';status.textContent=paused?'Automatic refresh paused':'Resuming sensor updates...';clearTimeout(timer);if(!paused){delay=baseDelay;refresh();}});
document.addEventListener('visibilitychange',()=>{clearTimeout(timer);if(!document.hidden&&!paused){delay=baseDelay;schedule();}});schedule();
})();
