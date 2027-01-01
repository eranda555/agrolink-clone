const find=s=>document.querySelector(s);
const main=find("main.admin");
const filters=find("#admin-filters");
const notice=find("#admin-error");
const headers={"X-Requested-With":"XMLHttpRequest"};
const key=path=>"admin:"+main.dataset.owner+":"+path;
const dialog=find("#admin-dialog");
const actionForm=find("#admin-action");
const provision=find("#provision");

function error(message,retry) {
  const box=dialog?.open?dialog.querySelector("[role=alert]"):notice;
  box.replaceChildren(message+" ");
  if (retry) {
    const button=document.createElement("button");
    button.type="button";
    button.textContent="Retry";
    button.onclick=retry;
    box.append(button);
  }
  box.hidden=false;
  box.focus();
}
function saved(path) {
  try { return JSON.parse(sessionStorage.getItem(key(path))); } catch { return null; }
}
const back=find(".admin-back");
if (back) back.search=saved(back.pathname)?.search||"";
const dates=filters||find("#report-range");
function validDates() {
  if (!dates?.elements.to) return true;
  const {from,to}=dates.elements;
  to.setCustomValidity(from.value && to.value && from.value>to.value?"Choose an end date on or after the start date.":"");
  return to.reportValidity();
}
if (dates?.elements.to) dates.oninput=validDates;
if (filters) {
  const old=saved(location.pathname);
  if (old?.search===location.search) scrollTo(0,old.y);
  addEventListener("pagehide",()=>{
    try {sessionStorage.setItem(key(location.pathname),JSON.stringify({search:location.search,y:scrollY}));} catch {}
  });
  const results=find("#admin-results");
  let controller,timer;
  async function load(url,jump=false) {
    clearTimeout(timer);
    controller?.abort();
    const {signal}=controller=new AbortController();
    notice.hidden=true;
    results.inert=true;
    const skeleton=setTimeout(()=>results.setAttribute("aria-busy","true"),140);
    try {
      const response=await fetch(url,{signal,headers});
      if ([401,403].includes(response.status)) return location.reload();
      if (!response.ok) throw Error();
      const doc=new DOMParser().parseFromString(await response.text(),"text/html");
      if (signal.aborted) return;
      if (doc.querySelector("main.admin")?.dataset.owner!==main.dataset.owner) return location.reload();
      const fresh=doc.querySelector("#admin-results");
      results.replaceChildren(...fresh.childNodes);
      history.replaceState(null,"",url);
      if (jump) filters.scrollIntoView({block:"start"});
    } catch {
      if (!signal.aborted) error("Could not refresh the list.",()=>load(url,jump));
    } finally {
      clearTimeout(skeleton);
      if (controller.signal===signal) {
        results.inert=false;
        results.removeAttribute("aria-busy");
      }
    }
  }
  function apply() {
    if (!validDates()) return;
    const url=new URL(location.href);
    url.search=new URLSearchParams(new FormData(filters));
    load(url);
  }
  filters.onsubmit=e=>{e.preventDefault();apply();};
  filters.onchange=apply;
  filters.elements.q?.addEventListener("input",()=>{
    controller?.abort();
    clearTimeout(timer);
    timer=setTimeout(apply,230);
  });
  main.addEventListener("click",e=>{
    const link=e.target.closest(".admin-page");
    if (!link || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    if (!link.search) {
      for (const el of filters.querySelectorAll("input,select")) {
        if (el.tagName==="SELECT") {el.selectedIndex=0;el.dispatchEvent(new Event("sync"));}
        else {el.value="";el.setCustomValidity("");}
      }
    }
    load(link.href,true);
  });
  addEventListener("pageshow",e=>{if (e.persisted) apply();});
}

function openDialog(action,title,message) {
  actionForm.elements.action.value=action;
  find("#dialog-title").textContent=title;
  if (find("#decision-copy")) find("#decision-copy").textContent=message;
  find("#admin-submit").textContent=action.endsWith("_category")?"Save category":"Confirm";
  dialog.querySelector("[role=alert]").hidden=true;
  dialog.showModal();
}
if (provision) provision.onsubmit=e=>{
  e.preventDefault();
  openDialog("provision","Grant administrator access?",
    provision.elements.name.value+" ("+provision.elements.email.value+") will be able to manage accounts, moderate content and view reports.");
};
if (dialog) {
  // Keep the shared listbox trigger from being treated as a dialog dismiss button.
  dialog.addEventListener("click",e=>{
    if (e.target.closest(".pick-trigger")) e.stopPropagation();
  });
  dialog.addEventListener("keydown",e=>{
    if (e.key==="Escape" && e.target.getAttribute("aria-expanded")==="true") e.preventDefault();
  },true);
  main.addEventListener("click",e=>{
    const decision=e.target.closest("[data-confirm]");
    if (decision) openDialog(decision.dataset.confirm,decision.textContent+"?",decision.dataset.message);
    const category=e.target.closest("[data-category],#add-category");
    if (category) {
      const row=JSON.parse(category.dataset.category||"{}");
      const f=actionForm.elements;
      f.id.value=row.category_id||"";
      f.version.value=row.version||"";
      f.name.value=row.category_name||"";
      f.description.value=row.description||"";
      f.status.value=row.status||"active";
      f.status.dispatchEvent(new Event("sync"));
      openDialog(row.category_id?"edit_category":"add_category",row.category_id?"Edit category":"Add category");
      f.name.focus();
    }
  });
  actionForm.onsubmit=async e=>{
    e.preventDefault();
    const submit=find("#admin-submit");
    if (submit.disabled) return;
    const data=new FormData(actionForm);
    if (provision) for (const [name,value] of new FormData(provision)) data.set(name,value);
    submit.disabled=find("#admin-cancel").disabled=true;
    submit.setAttribute("aria-busy","true");
    dialog.oncancel=e=>e.preventDefault();
    try {
      const response=await fetch(actionForm.getAttribute("action"),{method:"POST",headers,body:data});
      const result=await response.json();
      if (response.ok) {
        const url=new URL(result.redirect,location.href);
        if (filters && url.pathname===location.pathname) url.search=location.search;
        return location.replace(url);
      }
      if (response.status===409) {
        try {sessionStorage.setItem(key("conflict"),result.message);} catch {}
        return location.reload();
      }
      if (response.status===401) return location.reload();
      error(result.message);
    } catch { error("Could not confirm this change. Reload before trying again."); }
    submit.disabled=find("#admin-cancel").disabled=false;
    submit.removeAttribute("aria-busy");
    dialog.oncancel=null;
  };
}
try {
  const message=sessionStorage.getItem(key("conflict"));
  if (message) {sessionStorage.removeItem(key("conflict"));error(message);}
} catch {}
