(()=>{
const sidebar=document.querySelector('.sidebar'),toggle=document.querySelector('.nav-toggle'),overlay=document.querySelector('.nav-overlay'),close=document.querySelector('.nav-close');
if(!sidebar)return;
const mobile=window.matchMedia('(max-width: 1023px)');
function setOpen(open,restore=true){document.body.classList.toggle('nav-open',open);toggle.setAttribute('aria-expanded',String(open));overlay.hidden=!open;sidebar.inert=mobile.matches&&!open;if(open)close.focus();else if(restore&&mobile.matches)toggle.focus();}
toggle.addEventListener('click',()=>setOpen(!document.body.classList.contains('nav-open')));close.addEventListener('click',()=>setOpen(false));overlay.addEventListener('click',()=>setOpen(false));
document.addEventListener('keydown',e=>{if(!document.body.classList.contains('nav-open'))return;if(e.key==='Escape')setOpen(false);if(e.key==='Tab'){const items=[...sidebar.querySelectorAll('a,button')].filter(el=>el.getClientRects().length);const first=items[0],last=items.at(-1);if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}}});
mobile.addEventListener('change',()=>setOpen(false,false));setOpen(false,false);
})();
