const main=document.querySelector("main.inv");
const notice=main.querySelector("#inv-error");
const filters=main.querySelector("#inv-filters");
const key=path=>"investor:"+main.dataset.owner+":"+path;
const headers={"X-Requested-With":"XMLHttpRequest"};

function failure(message,retry,label="Retry") {
  const button=document.createElement("button");
  button.type="button";
  button.textContent=label;
  button.onclick=retry;
  notice.replaceChildren(message+" ",button);
  notice.hidden=false;
  notice.focus();
}

function restore(path) {
  try { return JSON.parse(sessionStorage.getItem(key(path))); } catch { return null; }
}
const back=main.querySelector(".inv-back");
if (back) back.search=restore(back.pathname)?.search||"";

let controller;
// Reuse the escaped server-rendered fragment for both initial and filtered views.
async function refresh(url,selector,jump=false) {
  controller?.abort();
  const request=controller=new AbortController();
  const target=main.querySelector(selector);
  notice.hidden=true;
  const timer=setTimeout(()=>{
    if (filters) {
      target.inert=true;
      target.setAttribute("aria-busy","true");
    }
  },140);
  try {
    const response=await fetch(url,{headers,signal:request.signal});
    if ([401,403].includes(response.status)) return location.reload();
    if (!response.ok) throw Error();
    const doc=new DOMParser().parseFromString(await response.text(),"text/html");
    if (request.signal.aborted) return;
    if (doc.querySelector("main.inv")?.dataset.owner!==main.dataset.owner) return location.reload();
    const fresh=doc.querySelector(selector);
    if (!fresh) throw Error();
    target.replaceChildren(...fresh.childNodes);
    if (filters) history.replaceState(null,"",url);
    if (jump) filters.scrollIntoView({block:"start"});
  } catch {
    if (!request.signal.aborted) failure("Unable to refresh this view.",()=>refresh(url,selector,jump));
  } finally {
    clearTimeout(timer);
    if (controller===request) {
      target.inert=false;
      target.removeAttribute("aria-busy");
    }
  }
}
if (filters) {
  const old=restore(location.pathname);
  if (old?.search===location.search) scrollTo(0,old.y);
  addEventListener("pagehide",()=>{
    try { sessionStorage.setItem(key(location.pathname),JSON.stringify({search:location.search,y:scrollY})); } catch {}
  });
  let timer;
  function load() {
    clearTimeout(timer);
    const url=new URL(location.href);
    url.search=new URLSearchParams(new FormData(filters));
    refresh(url,"#inv-results");
  }
  filters.onsubmit=e=>{e.preventDefault();load();};
  filters.elements.q.oninput=()=>{
    controller?.abort();
    clearTimeout(timer);
    timer=setTimeout(load,230);
  };
  filters.elements.filter.onchange=load;
  main.addEventListener("click",event=>{
    const link=event.target.closest(".inv-page");
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    clearTimeout(timer);
    const url=new URL(link.href);
    for (const name of ["q","filter"]) filters.elements[name].value=url.searchParams.get(name)||"";
    filters.elements.filter.dispatchEvent(new Event("sync"));
    refresh(url,"#inv-results",true);
  });
  addEventListener("pageshow",e=>{if (e.persisted) load();});
}
if (main.dataset.screen==="dashboard") {
  const reload=()=>{if (!document.hidden) refresh(location.href,"#inv-dashboard");};
  addEventListener("focus",reload);
  document.addEventListener("visibilitychange",reload);
  addEventListener("pageshow",e=>{if (e.persisted) reload();});
}
const dialog=main.querySelector("dialog");
if (dialog) main.querySelector("#inv-confirm").onclick=()=>dialog.showModal();
const form=main.querySelector(".inv-action");
if (form) form.onsubmit=async event=>{
  event.preventDefault();
  const button=form.querySelector(".button");
  if (button.disabled) return;
  button.disabled=true;
  button.setAttribute("aria-busy","true");
  notice.hidden=true;
  if (dialog) dialog.oncancel=e=>e.preventDefault();
  try {
    const response=await fetch(form.getAttribute("action"),{method:"POST",body:new FormData(form),headers});
    const result=await response.json();
    if (response.ok && result.redirect) return location.replace(result.redirect);
    dialog?.close();
    if (response.status===409) {
      sessionStorage.setItem(key("conflict"),result.message);
      return location.reload();
    }
    if ([401,403].includes(response.status)) return location.reload();
    failure(result.message||"Check the details.",()=>dialog?dialog.showModal():form.requestSubmit());
  } catch {
    dialog?.close();
    failure("We could not confirm the result.",()=>location.reload(),"Reload");
  }
  button.disabled=false;
  button.removeAttribute("aria-busy");
  if (dialog) dialog.oncancel=null;
};
try {
  const conflict=sessionStorage.getItem(key("conflict"));
  if (conflict) {
    sessionStorage.removeItem(key("conflict"));
    notice.textContent=conflict;
    notice.hidden=false;
  }
} catch { /* Storage may be disabled. */ }
