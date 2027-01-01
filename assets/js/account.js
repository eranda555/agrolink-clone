const find=s=>document.querySelector(s);
const profile=find("#profile-editor");
if (profile) {
  const fields=profile.elements;
  function sync() {
    if (fields.buyer_type) {
      const individual=fields.buyer_type.value==="individual";
      find("#business-info").hidden=individual;
      fields.business_name.required=!individual;
    }
    const unchanged=fields.email.value.trim()===fields.email.defaultValue;
    find("#email-check").hidden=unchanged;
    fields.password.required=!unchanged;
    fields.password.disabled=unchanged;
  }
  profile.addEventListener("input",sync);
  profile.addEventListener("change",sync);
  sync();
  const save=profile.querySelector("button.button");
  profile.addEventListener("submit",event=>{
    if (save.disabled) return event.preventDefault();
    save.disabled=true;
    save.setAttribute("aria-busy","true");
  });
  addEventListener("pageshow",()=>{
    save.disabled=false;
    save.removeAttribute("aria-busy");
    sync();
  });
}

const inbox=find("#inbox");
if (inbox) {
  let request,writing=false;
  function count(n) {
    find("#unread").textContent=n?" ("+n+")":"";
    find("#unread-total").textContent=n;
    inbox.dataset.unread=n;
  }
  function fail(text,retry) {
    const box=find("#inbox-error");
    const button=document.createElement("button");
    button.type="button";
    button.textContent="Retry";
    button.onclick=retry;
    box.replaceChildren(text+" ",button);
    box.hidden=false;
    button.focus();
  }
  async function load(url,feedback="") {
    request?.abort();
    const {signal}=request=new AbortController();
    const timer=setTimeout(()=>inbox.setAttribute("aria-busy","true"),150);
    find("#inbox-error").hidden=true;
    try {
      const res=await fetch(url,{signal,headers:{"X-Requested-With":"XMLHttpRequest"}});
      if (res.redirected) return location.assign(res.url);
      if (!res.ok) throw Error();
      const doc=new DOMParser().parseFromString(await res.text(),"text/html");
      if (signal.aborted) return;
      const fresh=doc.querySelector("#inbox");
      if (!fresh || doc.querySelector(".account-work").dataset.owner!==find(".account-work").dataset.owner)
        return location.reload();
      inbox.replaceChildren(...fresh.childNodes);
      find("#farm-alerts").replaceChildren(...doc.querySelector("#farm-alerts").childNodes);
      count(Number(fresh.dataset.unread));
      history.replaceState(null,"",url);
      find("#read-feedback").textContent=feedback;
      if (feedback) find("#read-feedback").focus({preventScroll:true});
      else find("#inbox [aria-current]").focus();
    } catch {
      if (!signal.aborted) fail("Couldn’t refresh notifications.",()=>load(url,feedback));
    } finally {
      clearTimeout(timer);
      if (request.signal===signal) {
        request=null;
        inbox.removeAttribute("aria-busy");
      }
    }
  }
  inbox.addEventListener("click",event=>{
    const link=event.target.closest("nav a");
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    if (!writing) load(link.href);
  });
  inbox.addEventListener("submit",async event=>{
    event.preventDefault();
    if (writing || request) return;
    writing=true;
    const form=event.target;
    const row=form.closest("article");
    const button=form.querySelector("button");
    const old=Number(inbox.dataset.unread);
    const state=row.querySelector(".state");
    const prior=state.textContent;
    button.disabled=true;
    button.setAttribute("aria-busy","true");
    state.textContent="✓ Read";
    count(Math.max(0,old-1));
    find("#inbox-error").hidden=true;
    try {
      const res=await fetch(form.action,{method:"POST",body:new FormData(form)});
      if (res.status===401) return location.assign("session_expired.php");
      const result=await res.json();
      if (!res.ok) throw Error();
      count(result.unread);
      form.remove();
      if (new URL(location.href).searchParams.get("filter")==="unread") row.remove();
      await load(location.href,"Notification marked as read.");
    } catch {
      count(old);
      state.textContent=prior;
      button.disabled=false;
      button.removeAttribute("aria-busy");
      fail("Couldn’t mark this notification as read.",()=>form.requestSubmit());
    } finally { writing=false; }
  });
  addEventListener("pageshow",e=>{if (e.persisted) load(location.href);});
}
